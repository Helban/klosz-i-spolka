"""Open every page in fourteen window sizes and report what a visitor would see broken.

python3 checks/layout_sweep.py <base url> <screenshot dir> [page ...]      (needs playwright)

Reports: text squeezed into a sliver, words broken in the middle, texts lying on each other, content past the window's edge,
"full width" sections that stop short of it, pictures that did not load, script errors.
"""

import asyncio
import sys
from pathlib import Path

from playwright.async_api import Browser, async_playwright
from playwright.async_api import TimeoutError as PlaywrightTimeout

PAGES = {
    "start": "/",
    "lampy": "/lampy/",
    "lampy-filtr": "/lampy/?rodzaj=wiszace&moc=do-10",
    "lampy-pusto": "/lampy/?rodzaj=kinkiety&barwa=2200",
    "rodzaj": "/rodzaj-lamp/wiszace/",
    "lampa": "/lampy/kopula-60/",
    "lampa-stojaca": "/lampy/zuraw-160/",
    "realizacje": "/realizacje/",
    "realizacja": "/realizacje/stol-dla-dziesieciu/",
    "realizacja-ostatnia": "/realizacje/kacik-do-czytania/",
    "pracownia": "/pracownia/",
    "kontakt": "/kontakt/",
    "kontakt-lampa": "/kontakt/?lampa=kopula-60",
    "kontakt-wyslane": "/kontakt/?wyslane=1",
    "prywatnosc": "/polityka-prywatnosci/",
    "szukaj": "/?s=lampa",
    "nie-ma": "/nie-ma-takiej-strony/",
}
# Phones, a phone on its side, tablets both ways, laptops with a short window, a wide monitor.
WINDOWS = [
    *((320, 640), (360, 740), (390, 844), (844, 390), (600, 900), (820, 1180), (1024, 768)),
    *((1280, 593), (1366, 640), (1440, 900), (1697, 950), (1920, 1080), (2560, 1300), (3440, 1440)),
]
TABS_AT_ONCE = 12

FIND_PROBLEMS = r"""() => {
  const problems = [];
  const name = (el) => `${el.tagName.toLowerCase()}${el.className && typeof el.className === 'string' ? '.' + el.className.split(' ')[0] : ''} "${el.textContent.trim().replace(/\s+/g, ' ').slice(0, 40)}"`;
  const isForReaders = (el) => { for (let e = el; e && e !== document.body; e = e.parentElement) { const s = getComputedStyle(e); if (s.clipPath === 'inset(50%)' || e.matches('.skip-link,.screen-reader-text,[aria-hidden="true"]')) return true; } return false; };
  const isShown = (el) => el.checkVisibility({ opacityProperty: true, visibilityProperty: true }) && !isForReaders(el);
  // Without the strip kept free for the scrollbar.
  const width = Math.round(document.body.getBoundingClientRect().width);
  if (document.documentElement.scrollWidth > width) problems.push(`page scrolls sideways by ${document.documentElement.scrollWidth - width}px`);
  const texts = [...document.querySelectorAll('h1,h2,h3,p,li,dt,dd,label,legend,a,button,output,span')]
    .filter((el) => isShown(el) && [...el.childNodes].some((n) => n.nodeType === 3 && n.textContent.trim()))
    .map((el) => {
      const range = document.createRange(); range.selectNodeContents(el);
      return { el, boxes: [...range.getClientRects()].filter((b) => b.width > 1 && b.height > 1), box: el.getBoundingClientRect() };
    }).filter(({ boxes }) => boxes.length);
  for (const { el, boxes, box } of texts) {
    const words = el.textContent.trim().split(/\s+/).length;
    const lines = new Set(boxes.map((b) => Math.round(b.top))).size;
    if (words >= 5 && lines / words > 0.6) problems.push(`squeezed: ${words} words in ${lines} lines, ${Math.round(box.width)}px wide: ${name(el)}`);
    if (boxes.some((b) => b.left < -1 || b.right > width + 1)) problems.push(`text past the edge: ${name(el)}`);
  }
  for (const { el } of texts) for (const node of el.childNodes) {
    if (node.nodeType !== 3) continue;
    for (const { 0: word, index } of node.textContent.matchAll(/[\p{L}\d@.]{4,}/gu)) {
      const range = document.createRange(); range.setStart(node, index); range.setEnd(node, index + word.length);
      const lines = new Set([...range.getClientRects()].filter((b) => b.width > 1).map((b) => Math.round(b.top))).size;
      if (lines > 1) problems.push(`word broken into ${lines} lines: ${word} in ${name(el)}`);
    }
  }
  for (let i = 0; i < texts.length; i++) for (let j = i + 1; j < texts.length; j++) {
    const a = texts[i], b = texts[j];
    if (a.el.contains(b.el) || b.el.contains(a.el)) continue;
    const hit = a.boxes.some((p) => b.boxes.some((q) => Math.min(p.right, q.right) - Math.max(p.left, q.left) > 3 && Math.min(p.bottom, q.bottom) - Math.max(p.top, q.top) > 5));
    if (hit) problems.push(`overlap: ${name(a.el)} / ${name(b.el)}`);
  }
  for (const el of document.querySelectorAll('.alignfull')) {
    const box = el.getBoundingClientRect();
    if (isShown(el) && (box.left > 1 || box.right < width - 1)) problems.push(`full-width section stops at ${Math.round(box.left)}..${Math.round(box.right)} of ${width}: ${name(el)}`);
  }
  for (const el of document.querySelectorAll('a,button,select,input:not([type=hidden])')) {
    const box = (el.matches('input[type=radio]') ? el.closest('label') : el).getBoundingClientRect();
    if (isShown(el) && width < 800 && !el.closest('p') && box.height < 24) problems.push(`target ${Math.round(box.width)}x${Math.round(box.height)}: ${name(el)}`);
  }
  for (const img of document.images) if (isShown(img) && !(img.complete && img.naturalWidth)) problems.push(`picture missing: ${img.currentSrc.slice(-50)}`);
  return problems;
}"""


async def visit(browser: Browser, base: str, folder: Path, page_name: str, window: tuple[int, int], tabs: asyncio.Semaphore) -> list[str]:
    async with tabs:
        is_handheld = min(window) < 600 or window[1] > window[0]
        page = await browser.new_page(viewport={"width": window[0], "height": window[1]}, is_mobile=is_handheld, has_touch=is_handheld)
        errors: list[str] = []
        page.on("pageerror", lambda error: errors.append(f"script: {error}"))
        answer = await page.goto(base + PAGES[page_name])
        if answer.status >= 400 and page_name != "nie-ma":
            errors.append(f"HTTP {answer.status}")
        if page_name == "start":
            await page.wait_for_selector(".is-live", timeout=20000)
        # Scroll through like a visitor, so lazy pictures load.
        await page.evaluate("async () => { for (let y = 0; y < document.body.scrollHeight; y += 500) { scrollTo(0, y); await new Promise((r) => setTimeout(r, 60)); } scrollTo(0, 0); }")
        try:
            await page.wait_for_function("[...document.images].every((img) => !img.checkVisibility({ opacityProperty: true, visibilityProperty: true }) || (img.complete && img.naturalWidth))", timeout=8000)
        except PlaywrightTimeout:
            errors.append("pictures still loading after 8 s")
        problems = errors + await page.evaluate(FIND_PROBLEMS)
        await page.screenshot(path=folder / f"{page_name}-{window[0]}.png", full_page=True)
        await page.close()
        return [f"{page_name} {window[0]}x{window[1]}: {problem}" for problem in problems]


async def main() -> int:
    base, folder, *names = sys.argv[1:]
    target = Path(folder)
    target.mkdir(parents=True, exist_ok=True)
    tabs = asyncio.Semaphore(TABS_AT_ONCE)
    async with async_playwright() as playwright:
        browser = await playwright.chromium.launch(
            args=["--use-angle=swiftshader", "--enable-unsafe-swiftshader"],
            ignore_default_args=["--hide-scrollbars"],
        )
        visits = [visit(browser, base, target, name, window, tabs) for name in names or PAGES for window in WINDOWS]
        found = [problem for problems in await asyncio.gather(*visits) for problem in problems]
    print("\n".join(found))
    print(f"{len(visits)} views, {len(found)} problems")
    return 1 if found else 0


if __name__ == "__main__":
    sys.exit(asyncio.run(main()))
