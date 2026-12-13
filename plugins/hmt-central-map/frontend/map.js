"use strict";

const translations = {
  tr: {
    eyebrow: "81 İL. SINIRSIZ KEŞİF.",
    title: "Türkiye’yi kendi ritminizde keşfedin.",
    intro: "Haritada bir şehir seçin; kıyıdan dağlara, tarihten sofralara uzanan yolculuğunuza başlayın.",
    mapEyebrow: "Şehir rehberi",
    mapTitle: "Türkiye haritası",
    loading: "Harita yükleniyor…",
    legendLive: "Yayında",
    legendPlanned: "Hazırlanıyor",
    legendSoon: "Yakında",
    detailEyebrow: "Bir şehir seçin",
    detailTitle: "Bir sonraki durağınız neresi?",
    detailIntro: "Şehirlerin üzerine gelin veya klavyeyle odaklanın. Yayındaki şehirler kendi rehber sayfalarına bağlanır.",
    explore: "Şehri keşfet",
    sourceNote: "Coğrafi veri kaynağı: data/source.json (yerel prototip).",
    footer: "Türkiye’nin hikâyesi, şehir şehir.",
    status_live: "Yayında",
    status_planned: "Hazırlanıyor",
    status_soon: "Yakında",
    mapError: "Harita bulunamadı. Önce README’deki indirme betiğini çalıştırın."
  },
  en: {
    eyebrow: "81 PROVINCES. ENDLESS DISCOVERY.",
    title: "Discover Türkiye at your own pace.",
    intro: "Choose a province on the map and begin a journey from the coast to the mountains, from history to the table.",
    mapEyebrow: "City guide",
    mapTitle: "Map of Türkiye",
    loading: "Loading map…",
    legendLive: "Live",
    legendPlanned: "In progress",
    legendSoon: "Coming soon",
    detailEyebrow: "Choose a province",
    detailTitle: "Where will your journey take you?",
    detailIntro: "Hover over a province or focus it with your keyboard. Live city guides link to their pages.",
    explore: "Explore city",
    sourceNote: "Boundary source: data/source.json (local prototype).",
    footer: "The story of Türkiye, one city at a time.",
    status_live: "Live",
    status_planned: "In progress",
    status_soon: "Coming soon",
    mapError: "Map not found. Run the download script described in README first."
  }
};

let language = "tr";
let cityData = {};
let regionData = {};
let currentCode = null;
const initialized = new WeakSet();
const mapObject = document.querySelector("#turkey-map");
const loading = document.querySelector("#map-loading");
const mapError = document.querySelector("#map-error");

function text(key) {
  return translations[language][key] || key;
}

function applyLanguage(nextLanguage) {
  language = nextLanguage === "en" ? "en" : "tr";
  document.documentElement.lang = language;

  document.querySelectorAll("[data-i18n]").forEach((element) => {
    const key = element.dataset.i18n;
    if (translations[language][key]) element.textContent = text(key);
  });

  document.querySelectorAll("[data-language]").forEach((button) => {
    button.setAttribute("aria-pressed", String(button.dataset.language === language));
  });

  const svg = mapObject.contentDocument?.querySelector("svg");
  if (svg) {
    svg.setAttribute("aria-label", text("mapTitle"));
    svg.querySelectorAll("[data-label-code]").forEach(el => {
      const city = cityData.provinces?.[el.dataset.labelCode];
      if (city) el.textContent = city.name[language];
    });

    svg.querySelectorAll("[data-pcode]").forEach(p => p.setAttribute("aria-label", cityData.provinces?.[p.dataset.pcode]?.name?.[language] || p.dataset.pcode));
  }
  mapObject.setAttribute("aria-label", text("mapTitle"));
  if (!mapError.hidden) mapError.textContent = text("mapError");
  if (currentCode) showProvince(currentCode);
}

function showProvince(pcode) {
  const province = cityData.provinces?.[String(pcode)];
  if (!province) return;
  currentCode = pcode;

  const name = province.name?.[language] || province.name?.tr || "—";
  const detailName = document.querySelector("#detail-name");
  const description = document.querySelector("#detail-description");
  const link = document.querySelector("#detail-link");
  const status = document.querySelector("#detail-status");

  detailName.textContent = name;
  const photo = document.querySelector("#city-photo");
  photo.hidden = true;
  photo.removeAttribute("src");
  photo.alt = name;
  photo.onload = () => { photo.hidden = false; };
  photo.onerror = () => { photo.hidden = true; };
  if (province.image) photo.src = province.image;

  description.textContent = language === "tr"
      ? (regionData[pcode]?.region || "")
      : ({
          "Marmara":"Marmara",
          "Ege":"Aegean",
          "Akdeniz":"Mediterranean",
          "İç Anadolu":"Central Anatolia",
          "Karadeniz":"Black Sea",
          "Doğu Anadolu":"Eastern Anatolia",
          "Güneydoğu Anadolu":"Southeastern Anatolia"
        }[regionData[pcode]?.region] || "");
  
  const regionName = description.textContent;
  
  document.querySelector(".detail-card .eyebrow")
    .textContent = pcode.slice(-2) + " · " + regionName;
  description.textContent =
    (province.description?.[language] || "");
  status.textContent = text(`status_${province.status}`);
  status.hidden = true;

  let safe = null;
  try {
    const u = new URL(province.url?.[language]);
    const migrated = location.origin === "https://staging.hellomyturkiye.com";
    const origin = migrated ? location.origin : "https://hellomyturkiye.com";
    const path = migrated ? /^\/(?:sehirler|en\/cities)\/[^/]+\/$/ : /^\/hmt-test\/(?:sehirler|en\/cities)\/[^/]+\/$/;
    if (u.origin === origin && !u.username && !u.password && path.test(u.pathname) && !u.search && !u.hash) safe = u.href;
  } catch {}
  const live = province.status === "live" && !!safe;
  link.removeAttribute("href");
  link.hidden = !live;
  if (live) {
    link.href = safe;
    link.setAttribute("aria-label", `${text("explore")}: ${name}`);
  }
}

function setupSvg() {
  const svgDocument = mapObject.contentDocument;
  const svg = svgDocument?.querySelector("svg");
  if (!svg) {
    loading.hidden = true;
    mapError.textContent = text("mapError");
    mapError.hidden = false;
    return;
  }

  const paths = [...svg.querySelectorAll("[data-pcode]")];
  if (initialized.has(svg)) return;
  const codes = paths.map(p => p.dataset.pcode);
  if (paths.length !== 81 || new Set(codes).size !== 81 || Object.keys(cityData.provinces || {}).length !== 81 || codes.some(c => !cityData.provinces?.[c])) {
    loading.hidden = true; mapError.hidden = false; mapError.textContent = text("mapError"); return;
  }
  initialized.add(svg);
  mapError.hidden = true;
  let seen = new Set();

  for (const path of paths) {
    const pcode = String(path.dataset.pcode);
    if (seen.has(pcode)) {
      console.error("Duplicate province code in SVG:", pcode);
      continue;
    }
    seen.add(pcode);

    const province = cityData.provinces?.[pcode];
    if (!province) {
      console.error("Province missing in cities.json:", pcode);
      continue;
    }

    const status = province.status || "soon";
    path.style.fill = regionData[pcode]?.color || "#eadbd5";
    path.addEventListener("pointerenter", () => {
      path.style.filter = "brightness(0.88)";
    });
    path.addEventListener("pointerleave", () => {
      path.style.filter = "";
    });
    path.setAttribute("tabindex", "0");
    path.setAttribute("role", "button");
    path.setAttribute("aria-label", province.name?.[language] || province.name?.tr);
    path.setAttribute("aria-pressed", "false");
    path.setAttribute("vector-effect", "non-scaling-stroke");

    const activate = () => {
      svg.querySelectorAll(".province.is-selected").forEach((item) => {
        item.classList.remove("is-selected");
        item.setAttribute("aria-pressed", "false");
      });
      path.classList.add("is-selected");
      path.setAttribute("aria-pressed", "true");
      showProvince(pcode);
    };

    path.addEventListener("pointerenter", () => showProvince(pcode));
    path.addEventListener("focus", () => showProvince(pcode));
    path.addEventListener("click", activate);
    path.addEventListener("keydown", (event) => {
      if (event.key === "Enter" || event.key === " ") {
        event.preventDefault();
        activate();
      }
    });
  }

  document.querySelector("#map-count").textContent = `${seen.size} / 81`;
  if (seen.size !== 81) {
    console.error(`Expected 81 province features, found ${seen.size}.`);
  }
  loading.hidden = true;
}


function validCityData(data) {
  const cities = data?.provinces;
  if (!cities || typeof cities !== "object") return false;

  const codes = Object.keys(cities);
  if (codes.length !== 81) return false;

  return Array.from({length: 81}, (_, i) =>
    "TUR" + String(i + 1).padStart(3, "0")
  ).every(code => {
    const city = cities[code];
    return typeof city?.name?.tr === "string" &&
           typeof city?.name?.en === "string";
  });
}

async function loadCityData() {
  const api = new URLSearchParams(location.search).get("hmt_api");

  if (api) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 3500);

    try {
      const url = new URL(api, location.href);

      if (url.origin !== location.origin ||
          url.username || url.password || url.hash) {
        throw new Error("Invalid API origin");
      }

      const route = "/hmt-map/v1/cities";

      if (!url.pathname.endsWith("/wp-json" + route) &&
          url.searchParams.get("rest_route") !== route) {
        throw new Error("Invalid API route");
      }

      const response = await fetch(url.href, {
        signal: controller.signal,
        credentials: "omit",
        redirect: "error",
        cache: "no-store"
      });

      if (!response.ok) throw new Error("API unavailable");

      const data = await response.json();

      if (!validCityData(data)) {
        throw new Error("Invalid API data");
      }

      return data;
    } catch (error) {
      console.warn("HMT: Yerel veri yedegi kullaniliyor.");
    } finally {
      clearTimeout(timer);
    }
  }

  const response = await fetch("cities.json");

  if (!response.ok) throw new Error("City data unavailable");

  const data = await response.json();

  if (!validCityData(data)) {
    throw new Error("Invalid local city data");
  }

  if (api !== null) {
    for (const city of Object.values(data.provinces)) {
      city.url = {tr: "", en: ""};
      city.status = "soon";
    }
  }

  return data;
}

async function init() {
  document.querySelectorAll("[data-language]").forEach((button) => {
    button.addEventListener("click", () => applyLanguage(button.dataset.language));
  });

  try {
    cityData = await loadCityData();
    const regions = await fetch("province-regions.json");
    if (!regions.ok) throw new Error("Region data unavailable");
    regionData = await regions.json();

    mapObject.addEventListener("load", setupSvg);
    mapObject.addEventListener("error", () => {
      loading.hidden = true;
      mapError.textContent = text("mapError");
      mapError.hidden = false;
    });

    if (mapObject.contentDocument?.querySelector("svg")) setupSvg();
  } catch (error) {
    console.error(error);
    loading.hidden = true;
    mapError.textContent = text("mapError");
    mapError.hidden = false;
  }
}

applyLanguage("tr");
init();
