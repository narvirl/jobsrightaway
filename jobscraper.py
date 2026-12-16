#!/usr/bin/env python3
"""
jobscraper.py - one CLI to collect job postings from several job sites.

Sites: see SCRAPERS at the bottom (30 sources: APIs, ATS boards, India + global boards)

Setup:
    pip install requests beautifulsoup4 playwright
    playwright install chromium

Examples:
    python jobscraper.py -q "flutter developer" -l India
    python jobscraper.py -q "flutter developer" --sites naukri,hiringcafe --pages 3
    python jobscraper.py -q flutter --sites greenhouse --greenhouse-boards airbnb,stripe,figma
    python jobscraper.py -q "flutter developer" -l Dubai --sites naukrigulf --headed

Output: jobs_<timestamp>.csv and .json (change with --out).

NOTE: Respect each site's Terms of Service / robots.txt. Keep --delay polite and
use this for personal job hunting, not bulk redistribution. Greenhouse uses its
official public API; the others are best-effort HTML scraping and may break or be
blocked (Indeed and Naukri especially run bot protection).

Multi-country:
    --adzuna-country in,gb,us,sg     Adzuna's official API, one or more countries
    --michaelpage-tld co.in,ae,co.uk Michael Page country sites (plain HTML, no browser)
"""
import argparse
import csv
import json
import random
import re
import sys
import time
from dataclasses import dataclass, asdict, fields
from datetime import datetime
from urllib.parse import quote, quote_plus, urljoin

import requests
from bs4 import BeautifulSoup

DESC_LEN = 5000

UA = ("Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 "
      "(KHTML, like Gecko) Chrome/124.0 Safari/537.36")


# ----------------------------------------------------------------- model
@dataclass
class Job:
    source: str
    title: str
    company: str = ""
    location: str = ""
    url: str = ""
    posted: str = ""
    salary: str = ""
    experience: str = ""
    description: str = ""
    job_type: str = ""
    tags: str = ""


def clean(s):
    return re.sub(r"\s+", " ", s or "").strip()


def slugify(s):
    return re.sub(r"[^a-z0-9]+", "-", (s or "").lower()).strip("-")


# --------------------------------------------------------------- fetching
class Fetcher:
    def __init__(self, headless=True, delay=(2.0, 5.0)):
        self.headless = headless
        self.delay = delay
        self.session = requests.Session()
        self.session.headers.update({"User-Agent": UA, "Accept-Language": "en-US,en;q=0.9"})
        self._pw = self._browser = self._ctx = None

    def polite(self):
        time.sleep(random.uniform(*self.delay))

    def static(self, url, **kw):
        r = self.session.get(url, timeout=30, **kw)
        r.raise_for_status()
        return r

    def _start(self):
        if self._ctx:
            return
        try:
            from playwright.sync_api import sync_playwright
        except ImportError:
            raise RuntimeError("Playwright missing: pip install playwright && playwright install chromium")
        self._pw = sync_playwright().start()
        self._browser = self._pw.chromium.launch(headless=self.headless)
        self._ctx = self._browser.new_context(user_agent=UA, locale="en-US",
                                              viewport={"width": 1366, "height": 900})

    def rendered(self, url, wait_selector=None, capture_json=False):
        """Load a page in a real browser. Returns (html, [json payloads seen])."""
        self._start()
        page = self._ctx.new_page()
        captured = []
        if capture_json:
            def on_response(resp):
                try:
                    if "json" in resp.headers.get("content-type", ""):
                        captured.append(resp.json())
                except Exception:
                    pass
            page.on("response", on_response)
        try:
            page.goto(url, wait_until="domcontentloaded", timeout=60000)
            if wait_selector:
                try:
                    page.wait_for_selector(wait_selector, timeout=15000)
                except Exception:
                    pass
            else:
                page.wait_for_timeout(4000)
            for _ in range(3):  # trigger lazy loading
                page.mouse.wheel(0, 2500)
                page.wait_for_timeout(1000)
            html = page.content()
        finally:
            page.close()
        return html, captured

    def close(self):
        for obj in (self._ctx, self._browser):
            try:
                obj and obj.close()
            except Exception:
                pass
        if self._pw:
            self._pw.stop()


# ---------------------------------------------------------------- helpers
def text_of(node, selectors):
    for sel in selectors:
        el = node.select_one(sel)
        if el and clean(el.get_text()):
            return clean(el.get_text())
    return ""


def parse_jsonld(soup, source):
    """Many job pages embed schema.org JobPosting data - the most stable source."""
    jobs = []

    def walk(o):
        if isinstance(o, list):
            for i in o:
                walk(i)
        elif isinstance(o, dict):
            t = o.get("@type")
            if t == "JobPosting" or (isinstance(t, list) and "JobPosting" in t):
                org = o.get("hiringOrganization") or {}
                loc = o.get("jobLocation") or {}
                if isinstance(loc, list):
                    loc = loc[0] if loc else {}
                addr = (loc.get("address") or {}) if isinstance(loc, dict) else {}
                jobs.append(Job(
                    source=source, title=clean(o.get("title")),
                    company=clean(org.get("name") if isinstance(org, dict) else str(org)),
                    location=clean(", ".join(filter(None, [addr.get("addressLocality"),
                                                           addr.get("addressRegion"),
                                                           addr.get("addressCountry") if isinstance(addr.get("addressCountry"), str) else ""]))),
                    url=o.get("url", ""), posted=o.get("datePosted", ""),
                    description=clean(BeautifulSoup(o.get("description", ""), "html.parser").get_text())[:DESC_LEN]))
            for v in o.values():
                walk(v)

    for tag in soup.select('script[type="application/ld+json"]'):
        try:
            walk(json.loads(tag.string or ""))
        except Exception:
            pass
    return jobs


def heuristic_cards(soup, source, base, link_hint):
    """Fallback: treat every link whose href looks like a job link as a posting."""
    jobs, seen = [], set()
    for a in soup.find_all("a", href=True):
        href = urljoin(base, a["href"])
        title = clean(a.get_text())
        if not re.search(link_hint, href) or len(title) < 5 or href in seen:
            continue
        seen.add(href)
        card = a
        for _ in range(4):  # climb to the card container
            if card.parent and card.parent.name not in ("body", "html", "main"):
                card = card.parent
        jobs.append(Job(source=source, title=title, url=href,
                        description=clean(card.get_text())[:300]))
    return jobs


TITLE_KEYS = ("title", "job_title", "jobTitle", "position", "jobName")
URL_KEYS = ("url", "apply_url", "applyUrl", "job_url", "jobUrl", "jdURL", "absolute_url", "link")
COMPANY_KEYS = ("company", "companyName", "company_name", "employer", "company_name_display")
LOC_KEYS = ("location", "locations", "formatted_workplace_location", "placeholders")


def _s(v):
    if isinstance(v, dict):
        v = v.get("name") or v.get("display_name") or ""
    if isinstance(v, list):
        v = ", ".join(_s(x) for x in v[:3])
    return clean(str(v)) if v else ""


def harvest_json(obj, source, base):
    """Recursively find job-looking dicts in captured XHR/JSON responses."""
    out = []

    def walk(o):
        if isinstance(o, list):
            for i in o:
                walk(i)
        elif isinstance(o, dict):
            flat = dict(o)
            for v in o.values():  # merge one nested level (e.g. job_information)
                if isinstance(v, dict):
                    for k, vv in v.items():
                        flat.setdefault(k, vv)
            title = next((_s(flat[k]) for k in TITLE_KEYS if flat.get(k)), "")
            url = next((_s(flat[k]) for k in URL_KEYS if flat.get(k)), "")
            if title and url.startswith(("http", "/")):
                out.append(Job(
                    source=source, title=title, url=urljoin(base, url),
                    company=next((_s(flat[k]) for k in COMPANY_KEYS if flat.get(k)), ""),
                    location=next((_s(flat[k]) for k in LOC_KEYS if flat.get(k)), ""),
                    posted=_s(flat.get("datePosted") or flat.get("created") or flat.get("posted_at")),
                    salary=_s(flat.get("salary") or flat.get("compensation")),
                ))
            for v in o.values():
                walk(v)

    walk(obj)
    return out


# ---------------------------------------------------------------- scrapers
def scrape_greenhouse(f, a):
    """Official public Job Board API - reliable. Needs company board slugs."""
    if not a.greenhouse_boards:
        print("  [greenhouse] pass --greenhouse-boards slug1,slug2 (the slug in boards.greenhouse.io/<slug>)")
        return []
    jobs = []
    for slug in a.greenhouse_boards.split(","):
        slug = slug.strip()
        try:
            data = f.static(f"https://boards-api.greenhouse.io/v1/boards/{slug}/jobs?content=true").json()
        except Exception as e:
            print(f"  [greenhouse] {slug}: {e}")
            continue
        for j in data.get("jobs", []):
            title, loc = j.get("title", ""), (j.get("location") or {}).get("name", "")
            if not want(a, title) or not loc_ok(a, loc):
                continue
            desc = BeautifulSoup(j.get("content", ""), "html.parser").get_text()
            jobs.append(Job("greenhouse", clean(title), slug, loc, j.get("absolute_url", ""),
                            j.get("updated_at", ""), description=clean(desc)[:DESC_LEN]))
        f.polite()
    return jobs


def scrape_naukri(f, a):
    jobs = []
    for p in range(1, a.pages + 1):
        loc = f"-in-{slugify(a.location)}" if a.location else ""
        url = (f"https://www.naukri.com/{slugify(a.query)}-jobs{loc}{'-%d' % p if p > 1 else ''}"
               f"?k={quote_plus(a.query)}&l={quote_plus(a.location or '')}")
        html, _ = f.rendered(url, wait_selector="div.srp-jobtuple-wrapper")
        soup = BeautifulSoup(html, "html.parser")
        cards = soup.select("div.srp-jobtuple-wrapper")
        for c in cards:
            link = c.select_one("a.title")
            if not link:
                continue
            jobs.append(Job("naukri", clean(link.get_text()),
                            text_of(c, ["a.comp-name", ".comp-name"]),
                            text_of(c, ["span.locWdth", ".loc-wrap .locWdth"]),
                            link.get("href", ""), text_of(c, ["span.job-post-day"]),
                            text_of(c, ["span.sal-wrap", ".sal"]), text_of(c, ["span.expwdth"]),
                            text_of(c, ["span.job-desc", ".job-desc"])))
        if not cards:
            jobs += parse_jsonld(soup, "naukri") or heuristic_cards(soup, "naukri", url, r"/job-listings-")
        f.polite()
    return jobs


def scrape_naukrigulf(f, a):
    jobs = []
    for p in range(1, a.pages + 1):
        loc = f"-in-{slugify(a.location)}" if a.location else ""
        url = f"https://www.naukrigulf.com/{slugify(a.query)}-jobs{loc}{'-%d' % p if p > 1 else ''}"
        html, cap = f.rendered(url, capture_json=True)
        soup = BeautifulSoup(html, "html.parser")
        found = parse_jsonld(soup, "naukrigulf")
        for payload in cap:
            found += harvest_json(payload, "naukrigulf", "https://www.naukrigulf.com")
        found = found or heuristic_cards(soup, "naukrigulf", url, r"-jobs-?.*\d{5,}|/job/")
        jobs += found
        f.polite()
    return jobs


def scrape_indeed(f, a):
    jobs = []
    for p in range(a.pages):
        url = (f"https://{a.indeed_domain}/jobs?q={quote_plus(a.query)}"
               f"&l={quote_plus(a.location or '')}&start={p * 10}")
        html, _ = f.rendered(url, wait_selector="div.job_seen_beacon")
        soup = BeautifulSoup(html, "html.parser")
        cards = soup.select("div.job_seen_beacon")
        if not cards:
            print("  [indeed] no results - probably blocked by bot protection (try --headed)")
            break
        for c in cards:
            link = c.select_one("h2.jobTitle a")
            if not link:
                continue
            jobs.append(Job("indeed", clean(link.get_text()),
                            text_of(c, ['[data-testid="company-name"]']),
                            text_of(c, ['[data-testid="text-location"]']),
                            urljoin(f"https://{a.indeed_domain}", link.get("href", "")),
                            text_of(c, ["span.date", '[data-testid="myJobsStateDate"]']),
                            text_of(c, ['[data-testid="attribute_snippet_testid"]', ".salary-snippet-container"]),
                            description=text_of(c, [".underShelfFooter", "ul"])[:300]))
        f.polite()
    return jobs


# Michael Page country sites: TLD -> country name added to the card's location.
MICHAELPAGE_SITES = {
    "co.in": "India", "ae": "UAE", "co.uk": "UK", "com.sg": "Singapore", "com.au": "Australia",
    "com": "USA", "ca": "Canada", "com.hk": "Hong Kong", "com.my": "Malaysia",
    "co.za": "South Africa", "ie": "Ireland", "co.nz": "New Zealand",
}


def scrape_michaelpage(f, a):
    """Michael Page keyword pages (/jobs/<keyword>) on each country site. Plain HTML, no browser:
    robots.txt allows these pages (it only blocks /search/ and deep facet URLs)."""
    jobs = []
    for tld in [t.strip() for t in a.michaelpage_tld.split(",") if t.strip()]:
        base = f"https://www.michaelpage.{tld}"
        country = MICHAELPAGE_SITES.get(tld, "")
        seen = set()
        for p in range(a.michaelpage_pages):
            url = f"{base}/jobs/{slugify(a.query)}" + (f"?page={p}" if p else "")
            try:
                resp = f.session.get(url, timeout=30)
            except requests.RequestException as e:
                site_error(a, f"{tld} q={a.query}: {str(e)[:150]}")
                break
            if resp.status_code == 404:
                break
            if resp.status_code != 200:
                site_error(a, f"{tld} q={a.query}: HTTP {resp.status_code}")
                break
            found = [j for j in michaelpage_cards(BeautifulSoup(resp.text, "html.parser"), base, country)
                     if j.url not in seen]
            if not found:
                break
            seen.update(j.url for j in found)
            jobs += found
            f.polite()
    return jobs


def michaelpage_cards(soup, base, country):
    """One Job per /job-detail/ link; the card is the largest ancestor holding only that job."""
    jobs = []
    for link in soup.select('a[href*="/job-detail/"]'):
        href = urljoin(base, link["href"].split("?")[0])
        if any(j.url == href for j in jobs):
            continue
        card = link
        while card.parent and card.parent.name not in ("body", "html", "main") and \
                {x["href"].split("?")[0] for x in card.parent.select('a[href*="/job-detail/"]')} <= {link["href"].split("?")[0]}:
            card = card.parent
        heading = card.select_one("h2, h3, [class*=title]")
        title = clean((heading or link).get_text(" "))
        if len(title) < 3 or title.lower() in ("view job", "apply", "save job"):
            title = clean(link.get("title") or link.get_text(" "))
        if len(title) < 3 or title.lower() in ("view job", "apply", "save job"):
            continue
        location = text_of(card, ["[class*=location]"])
        if country and country.lower() not in location.lower():
            location = f"{location}, {country}" if location else country
        bullets = [clean(li.get_text(" ")) for li in card.select("li")]
        summary = text_of(card, ["[class*=summary]", "[class*=description]", "p"])
        jobs.append(Job("michaelpage", title, "", location, href,
                        salary=text_of(card, ["[class*=salary]"]),
                        job_type=text_of(card, ["[class*=contract]", "[class*=job-type]"]),
                        description=clean(" ".join([summary] + bullets))[:DESC_LEN]))
    return jobs


def scrape_hiringcafe(f, a):
    state = quote(json.dumps({"searchQuery": a.query}))
    url = f"https://hiring.cafe/?searchState={state}"
    html, cap = f.rendered(url, capture_json=True)
    jobs = []
    for payload in cap:
        jobs += harvest_json(payload, "hiringcafe", "https://hiring.cafe")
    if not jobs:
        soup = BeautifulSoup(html, "html.parser")
        jobs = parse_jsonld(soup, "hiringcafe") or heuristic_cards(soup, "hiringcafe", url, r"/viewjob/|/job/")
    if a.location:
        jobs = [j for j in jobs if not j.location or a.location.lower() in j.location.lower()]
    return jobs


# ============================================================ IT keyword sets
IT_CORE = ["software engineer", "developer", "devops", "data engineer",
           "qa engineer", "full stack", "mobile developer", "cloud engineer"]
IT_TERMS = ["software", "developer", "engineer", "devops", "sre", "data scientist",
            "data engineer", "machine learning", "qa", "sdet", "android", "ios", "flutter",
            "react", "node", "java", "python", ".net", "golang", "cloud", "full stack",
            "frontend", "front-end", "backend", "back-end", "cyber", "security engineer",
            "programmer", "architect", "ui/ux", "database", "dba", "sysadmin", "it support",
            "ai ", "ai/", "artificial intelligence", "llm", "genai", "generative ai", "mlops",
            "mobile", "react native", "kotlin", "swift", "manager", "head of", "director",
            "tech lead", "team lead", "product owner", "scrum master"]


def want(a, *texts):
    """True if the text matches any search term (used by feeds that return everything)."""
    blob = " ".join(t or "" for t in texts).lower()
    terms = a.match_terms
    if not terms:
        return True
    if a.match_terms is IT_TERMS:
        return any(t in blob for t in terms)
    # Exact phrase match (all words present), OR key-tech word alone (first word of term).
    # e.g. "flutter developer" matches "Flutter Engineer" because "flutter" is in blob.
    return any(all(w in blob for w in t.lower().split()) for t in terms) or \
           any(t.lower().split()[0] in blob for t in terms if t.strip())


def loc_ok(a, loc):
    if not a.strict_location or not a.location:
        return True
    l = (loc or "").lower()
    return a.location.lower() in l or "remote" in l or not l


def site_error(a, message):
    """Record a partial failure (one country, one query) in the run report without dropping the jobs found."""
    errors = getattr(a, "errors", None)
    if errors is not None and len(errors) < 20:
        errors.append(message)
    print(f"  ! {message}")


def getj(f, url, **kw):
    try:
        r = f.session.get(url, timeout=30, **kw)
        return r.json() if r.status_code == 200 else None
    except Exception:
        return None


def epoch(ms):
    try:
        return datetime.fromtimestamp(int(ms) / (1000 if int(ms) > 1e11 else 1)).strftime("%Y-%m-%d")
    except Exception:
        return ""


def strip_html(s, n=None):
    return clean(BeautifulSoup(s or "", "html.parser").get_text(" "))[:n or DESC_LEN]


def norm_date(v):
    """Best-effort: turn any date the sources give us into YYYY-MM-DD ('' if unknown)."""
    v = clean(str(v or ""))
    if not v:
        return ""
    if re.match(r"^\d{4}-\d{2}-\d{2}", v):
        return v[:10]
    if v.isdigit():
        return epoch(v)
    try:
        from email.utils import parsedate_to_datetime
        return parsedate_to_datetime(v).strftime("%Y-%m-%d")
    except Exception:
        pass
    m = re.search(r"(\d+)\+?\s*(hour|day|week|month)", v, re.I)
    if m:
        from datetime import timedelta
        n, unit = int(m.group(1)), m.group(2).lower()
        days = {"hour": 0, "day": 1, "week": 7, "month": 30}[unit] * n
        return (datetime.now() - timedelta(days=days)).strftime("%Y-%m-%d")
    if re.search(r"just now|today|few hours", v, re.I):
        return datetime.now().strftime("%Y-%m-%d")
    return ""


# ================================================= BULK feeds / APIs (no browser)
DEFAULT_BOARDS = """
stripe airbnb figma databricks cloudflare datadog gitlab coinbase robinhood
discord pinterest instacart anthropic vercel mongodb elastic twilio okta dropbox reddit
squarespace asana lyft doordash gusto brex flexport samsara toast roblox duolingo
openai linear ramp notion plaid retool deel remote cred meesho razorpay postman
browserstack zeta groww phonepe freshworks zoho swiggy dream11 sharechat
shopify atlassian canva intercom hubspot zendesk drift airtable zapier webflow miro loom
supabase planetscale hasura prisma railway neon clerk convex
wix typeform hotjar amplitude segment mixpanel pagerduty
grab gojek tokopedia flipkart myntra nykaa zomato swiggy urbancompany
byjus unacademy upstox smallcase niyo jupiter jar khatabook
ola paytm polygon zerodha zepto blinkit
verygoodventures invertase superformula
figma notion linear loom retool airplane
shipbob faire lattice rippling carta mercury
gusto remote ramp brex airbase
coinbase kraken gemini paxos consensys
huggingface cohere cohere mistral
cursor replit codeium tabnine
render fly modal replicate
prismatic courier stytch authzed
clickhouse motherduck turso
vanta drata secureframe
modern-treasury mercury column treasury-prime
acme-corp thoughtworks
careem tabby tamara ziina foodics propertyfinder qlub deriv kitopi sarwa baraka huspy
yassir bayzat salla lean tarabut unifonic nymcard pureharvest stake sary rewaa zid
""".split()


def scrape_ats(f, a):
    """Try Greenhouse, Lever, Ashby, Workable, SmartRecruiters for every company slug."""
    slugs = [s.strip() for s in (a.boards or "").split(",") if s.strip()] or DEFAULT_BOARDS
    if a.boards_file:
        slugs += [l.strip() for l in open(a.boards_file) if l.strip() and not l.startswith("#")]
    jobs = []
    for slug in dict.fromkeys(slugs):
        got = []
        d = getj(f, f"https://boards-api.greenhouse.io/v1/boards/{slug}/jobs?content=true")
        if d is None:  # boards hosted in Greenhouse's EU region (e.g. tamara) only answer there
            d = getj(f, f"https://boards-api.eu.greenhouse.io/v1/boards/{slug}/jobs?content=true")
        for j in (d or {}).get("jobs", []):
            got.append(Job("ats:greenhouse", clean(j.get("title")), slug, (j.get("location") or {}).get("name", ""),
                           j.get("absolute_url", ""), j.get("updated_at", ""), description=strip_html(j.get("content"))))
        d = getj(f, f"https://api.lever.co/v0/postings/{slug}?mode=json")
        for j in d if isinstance(d, list) else []:
            c = j.get("categories") or {}
            got.append(Job("ats:lever", clean(j.get("text")), slug, c.get("location", ""), j.get("hostedUrl", ""),
                           epoch(j.get("createdAt")), description=clean(j.get("descriptionPlain"))[:DESC_LEN]))
        d = getj(f, f"https://api.ashbyhq.com/posting-api/job-board/{slug}")
        for j in (d or {}).get("jobs", []):
            got.append(Job("ats:ashby", clean(j.get("title")), slug, j.get("location", ""), j.get("jobUrl", ""),
                           (j.get("publishedAt") or "")[:10], description=clean(j.get("descriptionPlain"))[:DESC_LEN]))
        d = getj(f, f"https://apply.workable.com/api/v1/widget/accounts/{slug}?details=true")
        for j in (d or {}).get("jobs", []):
            got.append(Job("ats:workable", clean(j.get("title")), slug,
                           ", ".join(filter(None, [j.get("city"), j.get("country")])), j.get("url", ""),
                           j.get("published_on", ""), description=strip_html(j.get("description"))))
        d = getj(f, f"https://api.smartrecruiters.com/v1/companies/{slug}/postings?limit=100")
        for j in (d or {}).get("content", []):
            loc = j.get("location") or {}
            got.append(Job("ats:smartrecruiters", clean(j.get("name")), (j.get("company") or {}).get("name", slug),
                           ", ".join(filter(None, [loc.get("city"), loc.get("country")])),
                           f"https://jobs.smartrecruiters.com/{slug}/{j.get('id')}", (j.get("releasedDate") or "")[:10]))
        got = [j for j in got if want(a, j.title) and loc_ok(a, j.location)]
        if got:
            print(f"    {slug}: {len(got)}")
        jobs += got
        time.sleep(0.3)
    return jobs


def scrape_remoteok(f, a):
    d = getj(f, "https://remoteok.com/api") or []
    return [Job("remoteok", clean(j.get("position")), clean(j.get("company")), j.get("location") or "Remote",
                j.get("url", ""), (j.get("date") or "")[:10],
                f"{j.get('salary_min', '')}-{j.get('salary_max', '')} USD" if j.get("salary_min") else "",
                description=strip_html(j.get("description")), tags=", ".join(j.get("tags") or []))
            for j in d if isinstance(j, dict) and j.get("position")
            and want(a, j.get("position"), " ".join(j.get("tags") or []))]


def scrape_weworkremotely(f, a):
    import xml.etree.ElementTree as ET
    feeds = ["remote-programming-jobs", "remote-full-stack-programming-jobs", "remote-back-end-programming-jobs",
             "remote-front-end-programming-jobs", "remote-devops-sysadmin-jobs", "remote-data-science-jobs"]
    jobs = []
    for fd in feeds:
        try:
            root = ET.fromstring(f.static(f"https://weworkremotely.com/categories/{fd}.rss").content)
        except Exception:
            continue
        for it in root.iter("item"):
            t = clean(it.findtext("title"))
            comp, _, title = t.partition(":")
            title = clean(title) or t
            if want(a, title):
                jobs.append(Job("weworkremotely", title, clean(comp), clean(it.findtext("region")) or "Remote",
                                it.findtext("link", ""), clean(it.findtext("pubDate")),
                                description=strip_html(it.findtext("description")),
                                job_type=clean(it.findtext("type")), tags=clean(it.findtext("category"))))
        time.sleep(0.5)
    return jobs


def scrape_arbeitnow(f, a):
    jobs = []
    for p in range(1, a.pages * 2 + 1):
        d = getj(f, f"https://www.arbeitnow.com/api/job-board-api?page={p}")
        if not d or not d.get("data"):
            break
        for j in d["data"]:
            if want(a, j.get("title"), " ".join(j.get("tags") or [])):
                jobs.append(Job("arbeitnow", clean(j.get("title")), clean(j.get("company_name")),
                                ("Remote - " if j.get("remote") else "") + clean(j.get("location")),
                                j.get("url", ""), epoch(j.get("created_at")), description=strip_html(j.get("description")),
                                job_type=", ".join(j.get("job_types") or []), tags=", ".join(j.get("tags") or [])))
    return jobs


def scrape_himalayas(f, a):
    jobs = []
    for p in range(a.pages * 3):
        d = getj(f, f"https://himalayas.app/jobs/api?limit=20&offset={p * 20}")
        if not d or not d.get("jobs"):
            break
        for j in d["jobs"]:
            if want(a, j.get("title"), " ".join(j.get("categories") or [])):
                jobs.append(Job("himalayas", clean(j.get("title")), clean(j.get("companyName")),
                                ", ".join(j.get("locationRestrictions") or []) or "Remote",
                                j.get("applicationLink") or j.get("guid", ""), epoch(j.get("pubDate")),
                                f"{j.get('minSalary') or ''}-{j.get('maxSalary') or ''}" if j.get("minSalary") else "",
                                description=strip_html(j.get("description")) or clean(j.get("excerpt")),
                                job_type=clean(j.get("employmentType")), tags=", ".join(j.get("categories") or [])))
        time.sleep(0.5)
    return jobs


def scrape_themuse(f, a):
    jobs = []
    for cat in ["Software Engineering", "Data and Analytics", "Data Science", "IT", "Computer and IT", "QA"]:
        for p in range(1, a.pages + 1):
            d = getj(f, f"https://www.themuse.com/api/public/jobs?category={quote(cat)}&page={p}")
            if not d or not d.get("results"):
                break
            for j in d["results"]:
                if want(a, j.get("name")):
                    jobs.append(Job("themuse", clean(j.get("name")), (j.get("company") or {}).get("name", ""),
                                    ", ".join(l.get("name", "") for l in j.get("locations", [])),
                                    (j.get("refs") or {}).get("landing_page", ""), (j.get("publication_date") or "")[:10],
                                    description=strip_html(j.get("contents")),
                                    tags=", ".join(c.get("name", "") for c in j.get("categories", []))))
    return jobs


def scrape_hnhiring(f, a):
    """Hacker News monthly 'Who is hiring?' thread - thousands of tech jobs."""
    d = getj(f, "https://hn.algolia.com/api/v1/search_by_date?query=%22Who%20is%20hiring%22"
                "&tags=story,author_whoishiring&hitsPerPage=5")
    hit = next((h for h in (d or {}).get("hits", []) if h.get("title", "").lower().startswith("ask hn: who is hiring")), None)
    if not hit:
        return []
    sid, jobs = hit["objectID"], []
    for p in range(a.pages * 2):
        d = getj(f, f"https://hn.algolia.com/api/v1/search?tags=comment,story_{sid}&hitsPerPage=500&page={p}")
        if not d or not d.get("hits"):
            break
        for c in d["hits"]:
            if str(c.get("parent_id")) != str(sid):
                continue
            txt = strip_html((c.get("comment_text") or "").replace("<p>", " \n "), 1500)
            first = clean(txt.split("|")[0] if "|" in txt[:200] else txt[:80])
            # real postings follow the "Company | Role | Location" convention; skip job-seekers & chatter
            if "|" not in txt[:250] or re.search(r"willing to relocate|seeking work|looking for work", txt[:300], re.I):
                continue
            if txt and want(a, txt):
                parts = [clean(x) for x in txt[:250].split("|")]
                jobs.append(Job("hn-whoishiring", clean(" | ".join(parts[1:3])) or first, parts[0],
                                next((x for x in parts if re.search(r"remote|onsite|hybrid", x, re.I)), ""),
                                f"https://news.ycombinator.com/item?id={c['objectID']}",
                                (c.get("created_at") or "")[:10], description=txt))
    return jobs


# ======================================== per-query API / HTML sources
def scrape_remotive(f, a):
    d = getj(f, f"https://remotive.com/api/remote-jobs?search={quote_plus(a.query)}&limit=200") or {}
    return [Job("remotive", clean(j.get("title")), clean(j.get("company_name")),
                clean(j.get("candidate_required_location")), j.get("url", ""),
                (j.get("publication_date") or "")[:10], clean(j.get("salary")),
                description=strip_html(j.get("description")), job_type=clean(j.get("job_type")),
                tags=", ".join(j.get("tags") or [])) for j in d.get("jobs", [])]


def scrape_workingnomads(f, a):
    """Working Nomads' public jobs feed (remote jobs worldwide), filtered locally by the search terms."""
    rows = getj(f, "https://www.workingnomads.com/api/exposed_jobs/")
    if rows is None:
        raise RuntimeError("Working Nomads feed did not answer")
    return [Job("workingnomads", clean(j.get("title")), clean(j.get("company_name")), clean(j.get("location")) or "Remote",
                j.get("url", ""), (j.get("pub_date") or "")[:10], description=strip_html(j.get("description")),
                tags=clean(str(j.get("tags") or ""))[:500])
            for j in rows if isinstance(j, dict) and want(a, j.get("title"), j.get("tags"), j.get("category_name"))]


def scrape_jobicy(f, a):
    d = getj(f, f"https://jobicy.com/api/v2/remote-jobs?count=50&tag={quote_plus(a.query)}") or {}
    return [Job("jobicy", clean(j.get("jobTitle")), clean(j.get("companyName")), clean(j.get("jobGeo")),
                j.get("url", ""), (j.get("pubDate") or "")[:10],
                f"{j.get('annualSalaryMin') or ''}-{j.get('annualSalaryMax') or ''} {j.get('salaryCurrency') or ''}"
                if j.get("annualSalaryMin") else "", description=strip_html(j.get("jobDescription")),
                job_type=", ".join(j.get("jobType") or []) if isinstance(j.get("jobType"), list) else clean(j.get("jobType")),
                tags=", ".join(j.get("jobIndustry") or []) if isinstance(j.get("jobIndustry"), list) else "")
            for j in d.get("jobs", [])]


def scrape_startup_jobs(f, a):
    """startup.jobs — public JSON API, no key needed."""
    jobs = []
    for p in range(1, a.pages + 2):
        d = getj(f, f"https://startup.jobs/api/v2/jobs?limit=50&page={p}&search={quote_plus(a.query)}")
        if not d or not d.get("jobs"):
            break
        for j in d["jobs"]:
            if not want(a, j.get("title", ""), j.get("jobTypes", [])):
                continue
            locs = j.get("locations") or [{}]
            loc = ", ".join(filter(None, [locs[0].get("city"), locs[0].get("country")])) if locs else "Remote"
            jobs.append(Job("startup.jobs", clean(j.get("title")), clean((j.get("company") or {}).get("name")),
                            loc, j.get("applyUrl") or j.get("url", ""), (j.get("publishedAt") or "")[:10],
                            description=strip_html(j.get("description", ""))[:DESC_LEN]))
        time.sleep(0.5)
    return jobs


def scrape_nodesk(f, a):
    """Remoteive remote jobs RSS (nodesk 404'd, remoteive is live)."""
    import xml.etree.ElementTree as ET
    for url in ["https://remoteive.com/feed/jobs", "https://remoteok.com/remote-jobs.rss"]:
        try:
            root = ET.fromstring(f.static(url, headers={"User-Agent": "Mozilla/5.0"}).content)
            jobs = []
            for item in root.iter("item"):
                title = clean(item.findtext("title"))
                if not want(a, title):
                    continue
                jobs.append(Job("nodesk", title, "", "Remote", item.findtext("link", ""),
                                clean(item.findtext("pubDate")),
                                description=strip_html(item.findtext("description", ""))[:DESC_LEN]))
            if jobs:
                return jobs
        except Exception:
            continue
    return []


def scrape_authentic_jobs(f, a):
    """Authentic Jobs — public RSS feed for tech/design roles."""
    import xml.etree.ElementTree as ET
    try:
        root = ET.fromstring(f.static(
            f"https://authenticjobs.com/jobs/rss/?keywords={quote_plus(a.query)}",
            headers={"User-Agent": "Mozilla/5.0"}).content)
    except Exception:
        return []
    jobs = []
    for item in root.iter("item"):
        title = clean(item.findtext("title"))
        if not want(a, title):
            continue
        company = clean(item.findtext("{http://jobs.pho.to/job}company") or "")
        location = clean(item.findtext("{http://jobs.pho.to/job}location") or "")
        jobs.append(Job("authentic-jobs", title, company, location,
                        item.findtext("link", ""), clean(item.findtext("pubDate")),
                        description=strip_html(item.findtext("description", ""))[:DESC_LEN]))
    return jobs


def scrape_jobs_via_rss(f, a):
    """Aggregate small but reliable free RSS job feeds."""
    import xml.etree.ElementTree as ET
    feeds = [
        ("jobspresso", "https://jobspresso.co/feed/"),
        ("authentic-jobs", "https://authenticjobs.com/jobs/rss/"),
        ("wphired", "https://www.wphired.com/feed/"),
        ("jobsintech", "https://jobsintech.io/jobs.rss"),
    ]
    jobs = []
    for source, url in feeds:
        try:
            root = ET.fromstring(f.static(url, headers={"User-Agent": "Mozilla/5.0"}).content)
        except Exception:
            continue
        for item in root.iter("item"):
            title = clean(item.findtext("title"))
            if not want(a, title):
                continue
            jobs.append(Job(source, title, "", "Remote", item.findtext("link", ""),
                            clean(item.findtext("pubDate")),
                            description=strip_html(item.findtext("description", ""))[:DESC_LEN]))
        time.sleep(0.3)
    return jobs


def scrape_workatastartup_extended(f, a):
    """Y Combinator Work at a Startup — extended categories API."""
    roles = ["eng", "product", "design", "data", "mobile"]
    jobs = []
    for role in roles:
        d = getj(f, f"https://www.workatastartup.com/companies/jobs?role={role}&limit=100")
        if not d:
            continue
        for j in (d if isinstance(d, list) else d.get("jobs", [])):
            title = clean(j.get("title") or j.get("job_title"))
            if not want(a, title):
                continue
            comp = (j.get("company") or {}).get("name", "")
            jobs.append(Job("workatastartup", title, clean(comp),
                            clean(j.get("remote") and "Remote" or j.get("location", "")),
                            j.get("url") or f"https://www.workatastartup.com/jobs/{j.get('id', '')}",
                            (j.get("created_at") or "")[:10]))
        time.sleep(0.3)
    return jobs


def scrape_linkedin(f, a):
    """LinkedIn jobs via Playwright (real browser, bypasses rate limiting). Falls back to guest API."""
    try:
        from playwright.sync_api import sync_playwright
        return _scrape_linkedin_playwright(a)
    except ImportError:
        pass
    return _scrape_linkedin_requests(f, a)


def _scrape_linkedin_playwright(a):
    from playwright.sync_api import sync_playwright
    jobs = []
    queries = [a.query] if a.query else ["flutter developer", "react native developer", "mobile developer"]
    location = quote_plus(a.location or "")
    with sync_playwright() as pw:
        browser = pw.chromium.launch(headless=True)
        ctx = browser.new_context(user_agent=(
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) "
            "AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36"
        ))
        page = ctx.new_page()
        for q in queries:
            url = (f"https://www.linkedin.com/jobs/search?keywords={quote_plus(q)}"
                   f"&location={location}&f_TPR=r86400&sortBy=DD")
            try:
                page.goto(url, timeout=30000, wait_until="domcontentloaded")
                page.wait_for_timeout(2000)
                cards = page.evaluate("""() => {
                    const cards = document.querySelectorAll('.job-search-card, [data-entity-urn]');
                    const jobs = [];
                    cards.forEach(card => {
                        const title = card.querySelector('.base-search-card__title, h3')?.innerText?.trim();
                        const company = card.querySelector('.base-search-card__subtitle a, h4 a')?.innerText?.trim();
                        const location = card.querySelector('.job-search-card__location')?.innerText?.trim();
                        const link = card.querySelector('a.base-card__full-link, a[href*="/jobs/view/"]')?.href;
                        const date = card.querySelector('time')?.getAttribute('datetime');
                        if (title && link) jobs.push({ title, company, location, link, date });
                    });
                    return jobs;
                }""")
                for j in cards:
                    jobs.append(Job(
                        "linkedin",
                        clean(j.get("title")),
                        clean(j.get("company")),
                        clean(j.get("location")),
                        (j.get("link") or "").split("?")[0],
                        (j.get("date") or "")[:10],
                    ))
            except Exception as e:
                print(f"  [linkedin-pw] error on '{q}': {e}")
        browser.close()
    print(f"  [linkedin-pw] scraped {len(jobs)} jobs via Playwright")
    return jobs


def _scrape_linkedin_requests(f, a):
    """Fallback: LinkedIn guest API (rate-limited)."""
    jobs = []
    for p in range(a.pages * 2):
        url = ("https://www.linkedin.com/jobs-guest/jobs/api/seeMoreJobPostings/search"
               f"?keywords={quote_plus(a.query)}&location={quote_plus(a.location or 'India')}&start={p * 25}&f_TPR=r2592000")
        r = f.session.get(url, timeout=30)
        if r.status_code != 200:
            print(f"  [linkedin] HTTP {r.status_code} (rate limited?) - stopping")
            break
        soup = BeautifulSoup(r.text, "html.parser")
        cards = soup.select("li")
        if not cards:
            break
        for li in cards:
            a_ = li.select_one("a.base-card__full-link")
            if not a_:
                continue
            t = li.select_one("time")
            jobs.append(Job("linkedin", text_of(li, ["h3.base-search-card__title"]),
                            text_of(li, ["h4.base-search-card__subtitle"]),
                            text_of(li, ["span.job-search-card__location"]),
                            a_.get("href", "").split("?")[0], t.get("datetime", "") if t else ""))
        f.polite()
    return jobs


# Adzuna country codes -> the name used to tag locations that come back without a country.
ADZUNA_COUNTRIES = {
    "in": "India", "gb": "UK", "us": "USA", "sg": "Singapore", "au": "Australia", "ca": "Canada",
    "de": "Germany", "nl": "Netherlands", "fr": "France", "it": "Italy", "es": "Spain", "at": "Austria",
    "be": "Belgium", "ch": "Switzerland", "nz": "New Zealand", "pl": "Poland", "za": "South Africa",
    "br": "Brazil", "mx": "Mexico",
}


def take_call(a, source):
    """Spend one call of a source's per-run budget (--adzuna-max-calls, --jooble-max-calls). False when spent."""
    budget = a.call_budget
    if budget.get(source, 1) <= 0:
        return False
    if source in budget:
        budget[source] -= 1
    return True


def scrape_adzena(f, a):
    """Adzuna's official search API, one or more countries (--adzuna-country in,gb,us).
    The first country gets every page; the others only page 1, to stay inside the API plan."""
    import os
    app_id, key = os.getenv("ADZUNA_APP_ID"), os.getenv("ADZUNA_APP_KEY")
    if not (app_id and key):
        print("  [adzuna] set ADZUNA_APP_ID / ADZUNA_APP_KEY (free at developer.adzuna.com) to enable")
        return []
    countries = [c.strip().lower() for c in a.adzuna_country.split(",") if c.strip()]
    jobs = []
    for i, country in enumerate(countries):
        if country not in ADZUNA_COUNTRIES:
            site_error(a, f"unknown Adzuna country '{country}'")
            continue
        # -l India only makes sense on the India API; other countries search the whole country.
        where = a.location if i == 0 else ""
        for p in range(1, (a.pages if i == 0 else 1) + 1):
            if not take_call(a, "adzuna"):
                return jobs
            try:
                r = f.session.get(f"https://api.adzuna.com/v1/api/jobs/{country}/search/{p}", timeout=30,
                                  params={"app_id": app_id, "app_key": key, "what": a.query, "where": where,
                                          "results_per_page": 50, "content-type": "application/json"})
            except requests.RequestException as e:
                site_error(a, f"{country} q={a.query}: {str(e)[:150]}")
                break
            if r.status_code != 200:
                site_error(a, f"{country} q={a.query}: HTTP {r.status_code}")
                break
            rows = r.json().get("results", [])
            for j in rows:
                loc = (j.get("location") or {}).get("display_name", "")
                if ADZUNA_COUNTRIES[country].lower() not in loc.lower():
                    loc = f"{loc}, {ADZUNA_COUNTRIES[country]}" if loc else ADZUNA_COUNTRIES[country]
                jobs.append(Job("adzuna", clean(j.get("title")), (j.get("company") or {}).get("display_name", ""),
                                loc, j.get("redirect_url", ""), (j.get("created") or "")[:10],
                                f"{j.get('salary_min') or ''}-{j.get('salary_max') or ''}" if j.get("salary_min") else "",
                                description=clean(j.get("description")), job_type=clean(j.get("contract_time"))))
            if len(rows) < 50:
                break
    return jobs


def scrape_jsearch(f, a):
    """OpenWebNinja JSearch API — capped at 6 calls/day (200 req/month free plan)."""
    import os, json as _json
    from datetime import date

    key = os.getenv("JSEARCH_API_KEY")
    if not key:
        print("  [jsearch] set JSEARCH_API_KEY to enable")
        return []

    # Daily rate-limit: track calls in storage/jsearch_usage.json
    usage_file = os.path.join(os.path.dirname(__file__), "storage", "jsearch_usage.json")
    today = str(date.today())
    try:
        with open(usage_file) as fh:
            usage = _json.load(fh)
    except (FileNotFoundError, ValueError):
        usage = {}
    daily_calls = usage.get(today, 0)
    if daily_calls >= 6:
        print(f"  [jsearch] daily limit reached ({daily_calls}/6 calls today) — skipping")
        return []

    # 2 Flutter + 4 rotating other tech roles (cycle daily for variety)
    flutter_queries = ["flutter developer", "flutter mobile developer"]
    other_queries = [
        "react developer", "node.js developer", "python developer",
        "data engineer", "devops engineer", "full stack developer",
        "android developer", "iOS developer", "AI engineer",
        "machine learning engineer", "backend developer", "cloud engineer",
    ]
    from datetime import datetime as _dt
    day_offset = _dt.now().timetuple().tm_yday
    # Pick 4 different "other" queries each day by rotating through the list
    todays_others = [other_queries[(day_offset + i) % len(other_queries)] for i in range(4)]
    base_queries = flutter_queries + todays_others
    if a.query:
        base_queries = [a.query] + [q for q in base_queries if q.lower() != a.query.lower()]
    queries_today = base_queries[:6 - daily_calls]

    jobs, calls_made = [], 0
    for q in queries_today:
        try:
            resp = f.session.get(
                "https://api.openwebninja.com/jsearch/search-v2",
                params={"query": q + (" " + a.location if a.location else "")},
                headers={"X-API-Key": key},
                timeout=30,
            )
            calls_made += 1
            data = resp.json()
            for j in data.get("data", []):
                jobs.append(Job(
                    "jsearch",
                    clean(j.get("job_title")),
                    clean(j.get("employer_name")),
                    clean(j.get("job_city") or j.get("job_country") or ""),
                    j.get("job_apply_link") or j.get("job_google_link") or "",
                    (j.get("job_posted_at_datetime_utc") or "")[:10],
                    clean(j.get("job_salary_currency", "") + " " + str(j.get("job_min_salary") or "") +
                          ("-" + str(j.get("job_max_salary")) if j.get("job_max_salary") else "")),
                    description=strip_html(j.get("job_description", ""))[:DESC_LEN],
                    job_type=clean(j.get("job_employment_type") or ""),
                ))
        except Exception as e:
            print(f"  [jsearch] error on query '{q}': {e}")
            break

    # Save updated usage
    usage[today] = daily_calls + calls_made
    os.makedirs(os.path.dirname(usage_file), exist_ok=True)
    with open(usage_file, "w") as fh:
        _json.dump({k: v for k, v in usage.items() if k >= str(date.today())}, fh)

    print(f"  [jsearch] used {calls_made} call(s) today ({usage[today]}/6 daily limit)")
    return jobs


# Country names for Jooble country sites (<cc>.jooble.org) and the countries Careerjet/Jooble cover.
JOOBLE_COUNTRIES = {
    "in": "India", "ae": "United Arab Emirates", "sa": "Saudi Arabia", "qa": "Qatar", "kw": "Kuwait", "bh": "Bahrain",
    "om": "Oman", "uk": "United Kingdom", "us": "United States", "ca": "Canada", "au": "Australia",
    "nz": "New Zealand", "sg": "Singapore", "my": "Malaysia", "ph": "Philippines", "id": "Indonesia",
    "th": "Thailand", "vn": "Vietnam", "pk": "Pakistan", "bd": "Bangladesh", "jp": "Japan", "kr": "South Korea",
    "hk": "Hong Kong", "za": "South Africa", "ng": "Nigeria", "ke": "Kenya", "eg": "Egypt", "ma": "Morocco",
    "de": "Germany", "fr": "France", "es": "Spain", "it": "Italy", "nl": "Netherlands", "be": "Belgium",
    "ch": "Switzerland", "at": "Austria", "ie": "Ireland", "pl": "Poland", "pt": "Portugal", "se": "Sweden",
    "dk": "Denmark", "fi": "Finland", "no": "Norway", "cz": "Czech Republic", "ro": "Romania", "hu": "Hungary",
    "gr": "Greece", "tr": "Turkey", "ua": "Ukraine", "br": "Brazil", "mx": "Mexico", "ar": "Argentina",
    "cl": "Chile", "co": "Colombia", "pe": "Peru",
}


def _jooble_searches(a):
    """(host, key, location, budget) for the main key and every country key in JOOBLE_COUNTRY_KEYS."""
    import os
    searches = []
    key = os.getenv("JOOBLE_API_KEY")
    if key:
        locations = [a.location] if a.location else [l.strip() for l in a.jooble_locations.split(",") if l.strip()]
        searches += [("jooble.org", key, location, "jooble") for location in locations or ["India"]]
    # JOOBLE_COUNTRY_KEYS="ae=KEY,uk=KEY": a free key per Jooble country site, each with its own 100 calls a day.
    for pair in (os.getenv("JOOBLE_COUNTRY_KEYS") or "").split(","):
        cc, _, ckey = pair.strip().partition("=")
        cc, ckey = cc.strip().lower(), ckey.strip()
        if cc and ckey:
            a.call_budget.setdefault(f"jooble:{cc}", a.jooble_country_max_calls)
            searches.append((f"{cc}.jooble.org", ckey, JOOBLE_COUNTRIES.get(cc, cc.upper()), f"jooble:{cc}"))
    return searches


def scrape_jooble(f, a):
    searches = _jooble_searches(a)
    if not searches:
        print("  [jooble] set JOOBLE_API_KEY (free at jooble.org/api/about) to enable")
        return []
    jobs = []
    for host, key, location, budget in searches:
        for p in range(1, a.jooble_pages + 1):
            if not take_call(a, budget):
                break
            try:
                # Jooble returns ~20 jobs a page by default; ask for more per call to get more out of the daily quota.
                r = f.session.post(f"https://{host}/api/{key}", timeout=30,
                                   json={"keywords": a.query, "location": location, "page": p,
                                         "ResultOnPage": a.jooble_per_page})
            except requests.RequestException as e:
                site_error(a, f"{host} {location} q={a.query}: {str(e).replace(key, '***')[:150]}")
                break
            if r.status_code != 200:
                site_error(a, f"{host} {location} q={a.query}: HTTP {r.status_code}")
                break
            rows = r.json().get("jobs", [])
            for j in rows:
                jobs.append(Job("jooble", clean(j.get("title")), clean(j.get("company")), clean(j.get("location")),
                                j.get("link", ""), (j.get("updated") or "")[:10], clean(j.get("salary")),
                                description=strip_html(j.get("snippet")), job_type=clean(j.get("type"))))
            if len(rows) < a.jooble_per_page:
                break
    return jobs


def _job_rows(d):
    """The first list of job-looking dicts in a JSON answer, wherever the API version puts it."""
    if isinstance(d, list):
        if d and isinstance(d[0], dict) and any(k in d[0] for k in ("titel", "stellenangebotsTitel", "beruf", "refnr", "referenznummer")):
            return d
        for v in d:
            rows = _job_rows(v)
            if rows:
                return rows
    elif isinstance(d, dict):
        for v in d.values():
            rows = _job_rows(v)
            if rows:
                return rows
    return []


def scrape_arbeitsagentur(f, a):
    """Germany's Federal Employment Agency job search (public API of arbeitsagentur.de, documented at bund.dev)."""
    jobs = []
    for p in range(1, a.pages + 1):
        rows, answered = [], []
        for version in ("v6", "v4"):
            d = getj(f, f"https://rest.arbeitsagentur.de/jobboerse/jobsuche-service/pc/{version}/jobs",
                     params={"was": a.query, "angebotsart": 1, "page": p, "size": 50},
                     headers={"X-API-Key": "jobboerse-jobsuche"})
            if d is None:
                continue
            answered.append(f"{version}: {', '.join(list(d)[:6]) if isinstance(d, dict) else type(d).__name__}")
            rows = _job_rows(d)
            if rows:
                break
        if not answered:
            site_error(a, f"q={a.query}: no answer from the Jobsuche API")
            break
        if not rows and p == 1 and a.query == a.queries[0]:
            # Log the answer's shape once, so the health page shows what changed.
            site_error(a, f"q={a.query}: no jobs in the answer ({'; '.join(answered)})")
        for j in rows:
            ref = j.get("refnr") or j.get("referenznummer") or ""
            place = j.get("arbeitsort") or {}
            if isinstance(place, list):
                place = place[0] if place else {}
            company = j.get("arbeitgeber")
            if isinstance(company, dict):
                company = company.get("name", "")
            url = j.get("externeUrl") or (f"https://www.arbeitsagentur.de/jobsuche/jobdetail/{ref}" if ref else "")
            jobs.append(Job("arbeitsagentur", clean(j.get("titel") or j.get("stellenangebotsTitel") or j.get("beruf")),
                            clean(company), ", ".join(filter(None, [clean(place.get("ort")), "Germany"])),
                            url, (j.get("aktuelleVeroeffentlichungsdatum") or j.get("eintrittsdatum") or "")[:10]))
        if len(rows) < 50:
            break
        f.polite()
    return jobs


def _india(a):
    return not a.location or "india" in a.location.lower()


def scrape_builtin(f, a):
    """Built In (builtin.com) server-rendered search, filtered to jobs in India (incl. remote India)."""
    jobs = []
    country = "IND" if _india(a) else ""
    for p in range(1, a.pages + 1):
        url = f"https://builtin.com/jobs?search={quote_plus(a.query)}" + (f"&country={country}" if country else "") + (f"&page={p}" if p > 1 else "")
        soup = BeautifulSoup(f.static(url).text, "html.parser")
        cards = soup.select('[data-id="job-card"]')
        if not cards:
            break
        for c in cards:
            link = c.select_one('[data-id="job-card-title"]')
            if not link:
                continue
            attrs = {}
            for icon in c.select("i[class*=fa-]"):
                wrap = icon.find_parent("div")
                span = wrap.find_next_sibling("span") if wrap else None
                name = next((x for x in icon.get("class", []) if x.startswith("fa-") and x not in ("fa-regular", "fa-solid")), "")
                if span and name and name not in attrs:
                    attrs[name] = clean(span.get_text(" "))
            mode = attrs.get("fa-house-building", "")
            location = attrs.get("fa-location-dot", "")
            if mode.lower() == "remote":
                location = f"Remote - {location}" if location else "Remote"
            elif mode.lower() == "hybrid":
                location = f"{location} (Hybrid)"
            date = c.select_one("span.bg-gray-01")
            desc = c.select_one("div.fs-sm.text-gray-04")
            skills = [clean(s.get_text()) for s in c.select("[class*=fs-xs] span, .d-inline-flex span") if 1 < len(clean(s.get_text())) < 40]
            jobs.append(Job("builtin", clean(link.get_text()), text_of(c, ['[data-id="company-title"]']), location,
                            urljoin("https://builtin.com", link.get("href", "")), clean(date.get_text()) if date else "",
                            attrs.get("fa-sack-dollar", ""), attrs.get("fa-trophy", ""),
                            clean(desc.get_text(" ")) if desc else "", tags=", ".join(dict.fromkeys(skills))[:500]))
        f.polite()
    return jobs


# words that are not Instahyre skills - "flutter developer" -> "flutter"
_GENERIC_WORDS = re.compile(r"\b(developer|developers|engineer|engineers|jobs?|specialist|expert)\b", re.I)


def scrape_instahyre(f, a):
    """Instahyre's public job-search JSON (India). Searches by skill, e.g. flutter, android, machine learning."""
    jobs = []
    skill = clean(_GENERIC_WORDS.sub("", a.query)) or a.query
    for p in range(a.pages):
        d = getj(f, "https://www.instahyre.com/api/v1/job_search", params={"skills": skill, "limit": 35, "offset": p * 35})
        rows = (d or {}).get("objects", [])
        if not rows:
            break
        for j in rows:
            emp = j.get("employer") or {}
            jobs.append(Job("instahyre", clean(j.get("title")), clean(emp.get("company_name")),
                            clean(j.get("locations")) or "India", j.get("sourced_apply_url") or j.get("public_url", ""),
                            description=clean(emp.get("instahyre_note")), tags=", ".join(j.get("keywords") or [])))
        if not (d.get("meta") or {}).get("next"):
            break
        f.polite()
    return jobs


def scrape_shine(f, a):
    """Shine.com server-rendered search results (India)."""
    jobs = []
    loc = f"-in-{slugify(a.location)}" if a.location and not _india(a) else ""
    for p in range(1, a.pages + 1):
        url = f"https://www.shine.com/job-search/{slugify(a.query)}-jobs{loc}{'-%d' % p if p > 1 else ''}"
        soup = BeautifulSoup(f.static(url).text, "html.parser")
        cards = soup.select("article[class*=result-card_card]")
        if not cards:
            break
        for c in cards:
            link = c.select_one("h2 a[href]")
            if not link:
                continue
            meta = [clean(m.get_text()) for m in c.select("[class*=result-card_meta-text]")]
            exp = next((m for m in meta if re.search(r"yrs?\b", m, re.I)), "")
            salary = next((m for m in meta if m != exp and re.search(r"lakh|lpa|₹|disclosed|\d+\s*-\s*\d+", m, re.I)), "")
            location = next((m for m in reversed(meta) if m not in (exp, salary)), "India")
            skills = [clean(s.get_text()).strip("· ").strip() for s in c.select("[class*=result-card_skills-item]")]
            jobs.append(Job("shine", clean(link.get_text()), text_of(c, ["[class*=result-card_company]"]), location,
                            urljoin("https://www.shine.com", link.get("href", "").split("?")[0]),
                            text_of(c, ["[class*=result-card_posted]"]), "" if "disclosed" in salary.lower() else salary,
                            exp, tags=", ".join(s for s in skills if s)))
        f.polite()
    return jobs


def make_generic(name, build_url, hint, base, wait=None):
    """Browser-based scraper: JSON-LD -> captured XHR JSON -> link heuristics."""
    def run(f, a):
        jobs = []
        for p in range(a.pages):
            url = build_url(a, p)
            html, cap = f.rendered(url, wait_selector=wait, capture_json=True)
            soup = BeautifulSoup(html, "html.parser")
            found = parse_jsonld(soup, name)
            for payload in cap:
                found += harvest_json(payload, name, base)
            found = found or heuristic_cards(soup, name, url, hint)
            if not found:
                break
            jobs += found
            f.polite()
        return jobs
    return run


def _q(a):
    return quote_plus(a.query)


def _l(a):
    return quote_plus(a.location or "")


scrape_foundit = make_generic("foundit", lambda a, p: f"https://www.foundit.in/srp/results?query={_q(a)}&locations={_l(a)}&start={p * 15}&limit=15", r"/job/", "https://www.foundit.in")
scrape_timesjobs = make_generic("timesjobs", lambda a, p: f"https://www.timesjobs.com/candidate/job-search.html?searchType=personalizedSearch&from=submit&txtKeywords={_q(a)}&txtLocation={_l(a)}&sequence={p + 1}", r"job-detail|jobdetail", "https://www.timesjobs.com")
scrape_hirist = make_generic("hirist", lambda a, p: f"https://www.hirist.tech/search/{slugify(a.query)}.html?page={p + 1}", r"/j/", "https://www.hirist.tech")
scrape_dice = make_generic("dice", lambda a, p: f"https://www.dice.com/jobs?q={_q(a)}&location={_l(a)}&page={p + 1}", r"/job-detail/", "https://www.dice.com")
scrape_glassdoor = make_generic("glassdoor", lambda a, p: f"https://www.glassdoor.co.in/Job/jobs.htm?sc.keyword={_q(a)}&locKeyword={_l(a)}", r"/job-listing/|jl=", "https://www.glassdoor.co.in")
scrape_wellfound = make_generic("wellfound", lambda a, p: f"https://wellfound.com/role/{slugify(a.query)}", r"/jobs/\d+", "https://wellfound.com")
scrape_simplyhired = make_generic("simplyhired", lambda a, p: f"https://www.simplyhired.co.in/search?q={_q(a)}&l={_l(a)}&pn={p + 1}", r"/job/", "https://www.simplyhired.co.in")
scrape_ycombinator = make_generic("workatastartup", lambda a, p: f"https://www.workatastartup.com/jobs?query={_q(a)}", r"/jobs/\d+", "https://www.workatastartup.com")
scrape_cutshort = make_generic("cutshort", lambda a, p: f"https://cutshort.io/jobs/{slugify(a.query)}-jobs", r"/job/", "https://cutshort.io")
scrape_internshala = make_generic("internshala", lambda a, p: f"https://internshala.com/jobs/{slugify(a.query)}-jobs/page-{p + 1}", r"/job/detail/", "https://internshala.com")
scrape_apna = make_generic("apna", lambda a, p: f"https://apna.co/jobs?search={_q(a)}&location={_l(a)}", r"/job/", "https://apna.co")

# name -> (function, is_bulk). Bulk feeds return everything once and are filtered locally.
SCRAPERS = {
    # India
    "naukri": (scrape_naukri, False), "foundit": (scrape_foundit, False), "shine": (scrape_shine, False),
    "timesjobs": (scrape_timesjobs, False), "hirist": (scrape_hirist, False),
    "instahyre": (scrape_instahyre, False), "cutshort": (scrape_cutshort, False),
    "internshala": (scrape_internshala, False), "apna": (scrape_apna, False),
    "builtin": (scrape_builtin, False),
    # Gulf
    "naukrigulf": (scrape_naukrigulf, False),
    # Global. Naukri, NaukriGulf, Indeed, SimplyHired, Glassdoor, LinkedIn and Wellfound forbid automated
    # access in their terms and run bot protection: keep them for personal, local runs, not the daily import.
    # Michael Page is plain HTML on pages its robots.txt allows, so it needs no browser.
    "linkedin": (scrape_linkedin, False), "indeed": (scrape_indeed, False),
    "glassdoor": (scrape_glassdoor, False), "simplyhired": (scrape_simplyhired, False),
    "dice": (scrape_dice, False), "michaelpage": (scrape_michaelpage, False),
    "hiringcafe": (scrape_hiringcafe, False), "wellfound": (scrape_wellfound, False),
    "workatastartup": (scrape_ycombinator, False),
    # APIs / feeds (reliable, no browser needed)
    "ats": (scrape_ats, True), "greenhouse": (scrape_greenhouse, True),
    "hnhiring": (scrape_hnhiring, True), "remoteok": (scrape_remoteok, True),
    "weworkremotely": (scrape_weworkremotely, True), "arbeitnow": (scrape_arbeitnow, True),
    "himalayas": (scrape_himalayas, True), "themuse": (scrape_themuse, True),
    "remotive": (scrape_remotive, False), "jobicy": (scrape_jobicy, False),
    "adzuna": (scrape_adzena, False), "jooble": (scrape_jooble, False),
    "jsearch": (scrape_jsearch, True),
    "startup.jobs": (scrape_startup_jobs, True),
    "nodesk": (scrape_nodesk, True),
    "authentic-jobs": (scrape_authentic_jobs, True),
    "rss-feeds": (scrape_jobs_via_rss, True),
    "workingnomads": (scrape_workingnomads, True),
    "arbeitsagentur": (scrape_arbeitsagentur, False),
    "workatastartup-ext": (scrape_workatastartup_extended, True),
}
# the fast, reliable group - good default when you want results without bot-check headaches
API_SITES = ["ats", "hnhiring", "remoteok", "weworkremotely", "arbeitnow", "himalayas",
             "themuse", "remotive", "jobicy", "adzuna", "jooble", "jsearch",
             "startup.jobs", "nodesk", "authentic-jobs", "rss-feeds", "workatastartup-ext",
             "linkedin", "builtin", "instahyre", "shine", "michaelpage", "workingnomads", "arbeitsagentur"]


# -------------------------------------------------------------------- main
def main():
    ap = argparse.ArgumentParser(description="Scrape IT job postings from 30+ sources")
    ap.add_argument("-q", "--query", default="", help='comma-separated, e.g. "flutter developer,android developer"')
    ap.add_argument("--all-it", action="store_true", help="broad IT sweep (developer, devops, data, QA, cloud...)")
    ap.add_argument("-l", "--location", default="", help="e.g. India, Bangalore, Dubai, Remote")
    ap.add_argument("--strict-location", action="store_true", help="also filter bulk feeds/ATS boards by location")
    ap.add_argument("--sites", default="all", help="comma list, 'all', or 'api' (fast group). Available: " + ",".join(SCRAPERS))
    ap.add_argument("--pages", type=int, default=3, help="result pages per site/query")
    ap.add_argument("--boards", default="", help="extra company slugs for Greenhouse/Lever/Ashby/Workable/SmartRecruiters")
    ap.add_argument("--boards-file", default="", help="text file with one company slug per line")
    ap.add_argument("--greenhouse-boards", default="", help="slugs for the greenhouse-only scraper")
    ap.add_argument("--adzuna-country", default="in", help="comma list of Adzuna countries: " + ",".join(ADZUNA_COUNTRIES))
    ap.add_argument("--adzuna-max-calls", type=int, default=100, help="Adzuna API calls per run (0 = no limit)")
    ap.add_argument("--jooble-max-calls", type=int, default=40,
                    help="Jooble API calls per run (0 = no limit); the key's 100/day is shared with the site's sponsored jobs")
    ap.add_argument("--jooble-per-page", type=int, default=100, help="jobs asked for per Jooble API call")
    ap.add_argument("--jooble-pages", type=int, default=1, help="Jooble pages per query (each page is one API call)")
    ap.add_argument("--jooble-country-max-calls", type=int, default=90,
                    help="calls per run for each Jooble country key (JOOBLE_COUNTRY_KEYS)")
    ap.add_argument("--jooble-locations", default="India,United Arab Emirates",
                    help="Jooble locations searched for every query when -l is not given")
    ap.add_argument("--indeed-domain", default="in.indeed.com")
    ap.add_argument("--michaelpage-pages", type=int, default=1, help="Michael Page result pages per query and country")
    ap.add_argument("--michaelpage-tld", default="co.in",
                    help="comma list of Michael Page country sites: " + ",".join(MICHAELPAGE_SITES))
    ap.add_argument("--delay", type=float, default=3.0, help="avg seconds between browser requests")
    ap.add_argument("--headed", action="store_true", help="show the browser (helps with bot checks)")
    ap.add_argument("--out", default=f"jobs_{datetime.now():%Y%m%d_%H%M%S}", help="output file prefix")
    ap.add_argument("--report", default="", help="write per-site job counts and errors to this JSON file")
    a = ap.parse_args()
    a.call_budget = {name: n for name, n in (("adzuna", a.adzuna_max_calls), ("jooble", a.jooble_max_calls)) if n > 0}

    priority = [q.strip() for q in a.query.split(",") if q.strip()]
    if a.all_it:
        # -q with --all-it: search the given (priority) queries first, then the broad IT sweep.
        a.queries = list(dict.fromkeys(priority + IT_CORE))
        a.match_terms = list(dict.fromkeys([q.lower() for q in priority] + IT_TERMS))
    elif priority:
        a.queries = priority
        a.match_terms = priority
    else:
        ap.error("give -q \"your keywords\" or --all-it")
    if not a.greenhouse_boards:
        a.greenhouse_boards = a.boards or ",".join(DEFAULT_BOARDS)

    if a.sites == "all":
        sites = list(SCRAPERS)
    elif a.sites == "api":
        sites = API_SITES
    else:
        sites = [s.strip() for s in a.sites.split(",") if s.strip()]

    f = Fetcher(headless=not a.headed, delay=(a.delay * 0.6, a.delay * 1.4))
    all_jobs = []
    report = {}
    try:
        for site in sites:
            if site not in SCRAPERS:
                print(f"Unknown site: {site}")
                report[site] = {"jobs": 0, "errors": ["Unknown site"]}
                continue
            report[site] = {"jobs": 0, "errors": []}
            a.errors = report[site]["errors"]
            fn, bulk = SCRAPERS[site]
            print(f"Scraping {site} ...")
            for q in ([None] if bulk else a.queries):
                a.query = q or ", ".join(a.queries)
                try:
                    got = fn(f, a)
                except Exception as e:
                    print(f"  [{site}] failed: {str(e)[:120]}")
                    report[site]["errors"].append((f"q={q}: " if q else "") + str(e)[:200])
                    got = []
                print(f"  -> {len(got)} jobs" + (f"  (q={q})" if q else ""))
                report[site]["jobs"] += len(got)
                all_jobs += got
    finally:
        f.close()

    seen, unique = set(), []
    for j in all_jobs:
        # strip tracking params only - some sources (HN, Indeed) put the job id in the query string
        key = re.sub(r"[?&](utm_[a-z]+|ref|source|src|trk|refId|trackingId)=[^&#]*", "", j.url).split("#")[0].rstrip("?&") \
            or (j.title, j.company)
        if key not in seen and j.title and j.url:
            seen.add(key)
            j.posted = norm_date(j.posted)
            unique.append(j)

    import os
    if os.path.dirname(a.out):
        os.makedirs(os.path.dirname(a.out), exist_ok=True)
    cols = [x.name for x in fields(Job)]
    with open(a.out + ".csv", "w", newline="", encoding="utf-8-sig") as fh:
        w = csv.DictWriter(fh, fieldnames=cols)
        w.writeheader()
        w.writerows(asdict(j) for j in unique)
    with open(a.out + ".json", "w", encoding="utf-8") as fh:
        json.dump([asdict(j) for j in unique], fh, indent=2, ensure_ascii=False)

    by_src = {}
    for j in unique:
        by_src[j.source] = by_src.get(j.source, 0) + 1
    print("\nJobs per source:", dict(sorted(by_src.items(), key=lambda x: -x[1])))
    print(f"Saved {len(unique)} unique jobs -> {a.out}.csv / {a.out}.json")
    if a.report:
        with open(a.report, "w", encoding="utf-8") as fh:
            json.dump({"sites": report, "unique_jobs": len(unique)}, fh, indent=2, ensure_ascii=False)
    if not unique:
        sys.exit(2)


if __name__ == "__main__":
    main()
