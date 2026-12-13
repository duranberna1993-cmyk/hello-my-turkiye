function normalizeCity(v) {
  return String(v || "")
    .toLocaleLowerCase("tr")
    .replace(/ı/g,"i")
    .normalize("NFD")
    .replace(/[\u0300-\u036f]/g,"")
    .trim();
}

function findCities(query) {
  const q = normalizeCity(query);
  if (!q) return [];
  return Object.entries(cityData.provinces || {})
    .filter(([code, city]) =>
      [city.name.tr, city.name.en, code.slice(-2)]
      .some(v => normalizeCity(v).includes(q))
    ).slice(0,10);
}

const searchBox = document.createElement("div");
searchBox.className = "city-search-box";
searchBox.innerHTML = `
<input id="city-search" type="search"
placeholder="Şehir veya plaka kodu ara..."
aria-label="Şehir ara" autocomplete="off">
<div id="city-results" hidden></div>`;
document.querySelector(".map-heading").after(searchBox);

const searchInput = document.querySelector("#city-search");
const searchResults = document.querySelector("#city-results");

searchInput.addEventListener("input", () => {
  searchResults.replaceChildren();
  const matches = findCities(searchInput.value);
  searchResults.hidden = !matches.length;

  for (const [code, city] of matches) {
    const b = document.createElement("button");
    b.type = "button";
    b.textContent = code.slice(-2) + " · " + city.name[language];
    b.onclick = () => {
      const path = mapObject.contentDocument
        ?.querySelector(`[data-pcode="${code}"]`);
      if (path) path.dispatchEvent(new MouseEvent("click"));
      else showProvince(code);
      searchInput.value = city.name[language];
      searchResults.hidden = true;
    };
    searchResults.append(b);
  }
});

searchInput.addEventListener("keydown", e => {
  if (e.key === "Escape") searchResults.hidden = true;
  if (e.key === "Enter" && !searchResults.hidden) {
    e.preventDefault();
    searchResults.querySelector("button")?.click();
  }
});

document.addEventListener("click", e => {
  if (!searchBox.contains(e.target)) {
    searchResults.hidden = true;
  }
});

document.querySelectorAll("[data-language]").forEach(b => {
  b.addEventListener("click", () => {
    searchInput.placeholder = language === "tr"
      ? "Şehir veya plaka kodu ara..."
      : "Search city or plate code...";
    searchInput.setAttribute("aria-label", searchInput.placeholder);
    searchInput.value = "";
    searchResults.hidden = true;
  });
});
