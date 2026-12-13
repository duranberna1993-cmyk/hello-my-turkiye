(function () {
  'use strict';

  // One shared planner engine. City names, areas, routes, meals and stay wording
  // are supplied by the resolved city record; this file contains only generic UI.
  var labels = {
    style: {mixed:'Karışık', nature:'Doğa', culture:'Tarih & kültür', food:'Yeme-içme', relax:'Dinlenme'},
    type: {culture:'Tarih & kültür', nature:'Doğa & keşif', adventure:'Doğa & macera', sea:'Deniz & sahil', mixed:'Yerel keşif'},
    accommodation: {any:'Fark etmez', hotel:'Otel', bungalow:'Bungalov', camp:'Kamp', nature:'Doğa konaklaması'},
    budget: {any:'Fark etmez', economic:'Ekonomik', medium:'Orta', comfort:'Konforlu', premium:'Premium'},
    transport: {car:'Kendi aracım', rental:'Kiralık araç', bus:'Otobüs', train:'Tren', mixed:'Karma ulaşım', any:'Fark etmez'},
    travelers: {family:'Aile', couple:'Çift', friends:'Arkadaş grubu', solo:'Tek başına'},
    interest: {mixed:'Karışık', nature:'Doğa', sea:'Deniz', history:'Tarih', food:'Yeme-içme', adventure:'Macera', photo:'Fotoğraf', relax:'Dinlenme'}
  };
  var defaults = {style:'mixed', accommodation:'any', budget:'any', transport:'car', travelers:'family', interest:'mixed'};
  var english = false;
  var config = null;

  var englishText = {
    "Karışık": "Mixed",
    "Doğa": "Nature",
    "Tarih & kültür": "History & culture",
    "Yeme-içme": "Food & dining",
    "Dinlenme": "Relaxation",
    "Doğa & keşif": "Nature & exploration",
    "Doğa & macera": "Nature & adventure",
    "Deniz & sahil": "Sea & coast",
    "Yerel keşif": "Local exploration",
    "Fark etmez": "Any",
    "Otel": "Hotel",
    "Bungalov": "Bungalow",
    "Kamp": "Camping",
    "Doğa konaklaması": "Nature stay",
    "Ekonomik": "Economy",
    "Orta": "Mid-range",
    "Konforlu": "Comfort",
    "Kendi aracım": "My own car",
    "Kiralık araç": "Hire car",
    "Otobüs": "Coach",
    "Tren": "Train",
    "Karma ulaşım": "Mixed transport",
    "Aile": "Family",
    "Çift": "Couple",
    "Arkadaş grubu": "Friends",
    "Tek başına": "Solo",
    "Deniz": "Sea",
    "Tarih": "History",
    "Macera": "Adventure",
    "Fotoğraf": "Photography",
    "Kahvaltı": "Breakfast",
    "Sabah gezisi": "Morning outing",
    "Keşif": "Exploration",
    "Serbest keşif": "Explore at your own pace",
    "Öğle yemeği": "Lunch",
    "Öğleden sonra": "Afternoon",
    "Akşam yemeği": "Dinner",
    "Akşam programı": "Evening plans",
    "Konaklama için örnek saat": "Suggested time to settle in",
    "🚗 Ulaşım notu": "🚗 Transport note",
    " günlük yolculuğun hazır.": " days of travel are ready.",
    "Rotalar mümkün olduğunca aynı ilçede arka arkaya planlandı. Saatler ziyaret veya yol süresi garantisi değil, örnek zaman çizelgesidir.": "Routes in the same district are grouped where possible. Times are a suggested schedule. Check opening hours and travel times separately.",
    "{count} günlük plan mevcut {count} rotanın tamamını içerir; seçimler ilçe içindeki sıralamayı ve öneri notlarını kişiselleştirir. Bazı ortak duraklar tekrar edebilir.": "The {count}-day plan includes all {count} routes. Your choices affect the order within each district and the advice shown. Some stops may appear more than once.",
    "Şehir": "City",
    "Süre": "Duration",
    " gün": " days",
    "Tatil tarzı": "Trip style",
    "Konaklama": "Accommodation",
    "Bütçe": "Budget",
    "Ulaşım": "Transport",
    "Tatil grubu": "Travel group",
    "İlgi alanı": "Interests",
    "Gün gün rotan": "Your day-by-day itinerary",
    "Tüm günleri aç": "Expand all days",
    "Tüm günleri kapat": "Collapse all days",
    "Önemli bilgi.": "Before you go",
    " Bu program kişisel gezi önerisidir. Müze giriş koşulları, tesislerin açık olduğu günler, yürüyüş parkurlarının güvenliği, hava durumu, güncel fiyatlar ve rezervasyonlar ayrıca doğrulanmalıdır. Gerçek yol süreleri hesaplanmaz.": " This is a suggested itinerary. Check museum admission, opening days, trail safety, weather, current prices and booking requirements. Travel times are unavailable.",
    " Yeme-içme tercihi yerel çarşı ve bölgeleri öne çıkarır; henüz doğrulanmış restoran veya rezervasyon seçimi sunulmaz.": " Food preferences highlight local markets and districts. Check restaurant availability and book directly if needed.",
    " İstenen konaklama türünün bu rotada gerçekten mevcut ve müsait olduğu garanti edilmez.": " Check whether your chosen type of accommodation is available along the route.",
    "Planlayıcı hazır.": "Planner ready.",
    "Rota verisi şu anda yüklenemedi. Sayfayı yenileyip tekrar deneyin.": "Route data could not be loaded. Reload the page and try again.",
    "Rota verisi yüklenemedi.": "Route data could not be loaded.",
    "Bu gün sayısı için yeterli rota bulunamadı. Daha kısa bir süre seçebilirsiniz.": "There are too few routes for this trip length. Choose a shorter trip.",
    "Rota sayısı yeterli değil.": "There are too few routes.",
    " günlük {city} tatil planınız hazır.": " days of your {city} trip are ready.",
    "Ekonomik bütçe: ulaşım, yemek ve konaklama fiyatlarını karşılaştırın. Kamp seçeneği otomatik olarak dayatılmaz.": "Economy budget. Compare transport, food and accommodation costs. Camping remains optional.",
    "Orta bütçe: konaklama ve etkinlik fiyatlarını seyahat öncesinde kontrol edin.": "Mid-range budget. Check accommodation and activity prices before travelling.",
    "Konforlu bütçe: otel ve ulaşımın hizmet düzeyini ayrıca doğrulayın.": "Comfort budget. Check the level of service offered by hotels and transport providers.",
    "Premium bütçe: yüksek hizmet düzeyi, güncel fiyat ve müsaitlik ayrıca doğrulanmalıdır; doğrulanmış lüks işletme filtresi yoktur.": "Premium budget. Confirm service standards, current prices and availability with providers. A verified luxury filter is unavailable.",
    "Fiyatlar ve bütçeye göre gerçek işletme filtrelemesi henüz sunulmuyor.": "Compare prices directly with providers. Business filtering by budget is unavailable.",
    "Kendi aracınız için park olanaklarını, gerçek güzergâhı ve yol koşullarını önceden kontrol edin.": "Check parking, the actual route and road conditions before driving.",
    "Kiralık araç koşullarını, park imkânını ve gerçek yol süresini önceden doğrulayın.": "Check hire-car conditions, parking and actual travel times in advance.",
    "Otobüs ve ilçe içi bağlantıları ayrı doğrulayın; her gezi noktasına doğrudan sefer olmayabilir.": "Check coach and local connections separately. Some stops may require a transfer.",
    "Tren tüm bu rotalara ulaşmaz. İstasyon, sefer ve karayolu aktarmasını ayrıca planlayın.": "Rail serves only some routes. Check stations and services and plan onward road transfers.",
    "Tren, otobüs ve karayolu aktarmalarının güncel durumunu ayrı ayrı kontrol edin.": "Check current rail, coach and road connections separately.",
    "Gideceğiniz her noktanın ulaşım seçeneklerini ve aktarmalarını önceden doğrulayın.": "Check transport options and transfers for each stop in advance."
  };

  function escapeHtml(value) {
    return String(value == null ? '' : value).replace(/&/g, '&amp;').replace(/</g, '&lt;')
      .replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
  }
  function safeChoice(section, value) {
    return Object.prototype.hasOwnProperty.call(labels[section], value) ? value : defaults[section];
  }
  function plainText(value) { return String(value == null ? '' : value); }
  function normalizeText(str) { return plainText(str).toLocaleLowerCase('tr-TR'); }
  function containsAny(text, words) {
    return Array.isArray(words) && words.some(function (word) { return text.indexOf(word) !== -1; });
  }
  function hasKeyword(group, text) {
    return config && config.keywords && containsAny(text, config.keywords[group]);
  }
  function t(value) {
    return english && Object.prototype.hasOwnProperty.call(englishText, value) ? englishText[value] : value;
  }

  function scoreRoute(route, opts) {
    var score = 0, type = route.type;
    var haystack = normalizeText(route.search || (route.name + ' ' + (route.places || []).join(' ')));
    switch (opts.style) {
      case 'nature': score += type === 'nature' ? 32 : type === 'adventure' ? 28 : type === 'sea' ? 12 : type === 'mixed' ? 3 : -12; break;
      case 'culture': score += type === 'culture' ? 34 : type === 'mixed' ? 8 : -10; break;
      case 'relax': score += type === 'sea' ? 28 : type === 'nature' ? 22 : type === 'adventure' ? -12 : 2; break;
      case 'food':
        // No verified restaurant/price records: prefer public markets and cultural food stops.
        score += hasKeyword('food', haystack) ? 23 : 0;
        score += type === 'mixed' ? 6 : 0;
        break;
      default: break;
    }
    switch (opts.interest) {
      case 'nature': score += type === 'nature' ? 27 : type === 'adventure' ? 20 : 0; if (hasKeyword('nature', haystack)) score += 7; break;
      case 'sea': score += type === 'sea' ? 30 : 0; if (hasKeyword('sea', haystack)) score += 9; break;
      case 'history': score += type === 'culture' ? 28 : 0; if (hasKeyword('history', haystack)) score += 8; break;
      case 'food': if (hasKeyword('food_interest', haystack)) score += 28; if (type === 'mixed') score += 7; break;
      case 'adventure': score += type === 'adventure' ? 29 : type === 'nature' ? 9 : 0; if (hasKeyword('adventure', haystack)) score += 8; break;
      case 'photo': score += type === 'sea' || type === 'nature' ? 14 : 4; if (hasKeyword('photo', haystack)) score += 9; break;
      case 'relax': score += type === 'sea' || type === 'nature' ? 20 : type === 'adventure' ? -8 : 0; break;
      default: break;
    }
    // Gentle preferences, not unverified accessibility or suitability guarantees.
    if (opts.travelers === 'couple' && type === 'sea') score += 3;
    if (opts.travelers === 'friends' && type === 'adventure') score += 3;
    if (opts.travelers === 'family' && type === 'adventure') score -= 2;
    return score;
  }

  function selectRoutes(all, opts) {
    var days = opts.days;
    var areaOrder = config && Array.isArray(config.areaOrder) ? config.areaOrder : [];
    var ranked = all.map(function (route, index) {
      return {route: route, index: index, score: scoreRoute(route, opts)};
    });
    ranked.sort(function (a, b) { return b.score - a.score || a.index - b.index; });
    var cap = days <= 6 ? Math.ceil(days / 2) : days <= 12 ? 3 : days;
    var chosen = [], counts = {}, used = {};
    ranked.forEach(function (item) {
      var area = item.route.area || 'unknown';
      if (chosen.length < days && !used[item.route.name] && (counts[area] || 0) < cap) {
        chosen.push(item); counts[area] = (counts[area] || 0) + 1; used[item.route.name] = true;
      }
    });
    // Expand the selection when a shorter plan needs more routes than district caps allow.
    ranked.forEach(function (item) {
      if (chosen.length < days && !used[item.route.name]) { chosen.push(item); used[item.route.name] = true; }
    });
    // Keep district blocks together, retaining the theme preference within each block.
    chosen.sort(function (a, b) {
      var ai = areaOrder.indexOf(a.route.area), bi = areaOrder.indexOf(b.route.area);
      return (ai < 0 ? 99 : ai) - (bi < 0 ? 99 : bi) || (b.score - a.score) || (a.index - b.index);
    });
    return chosen.map(function (item) { return item.route; });
  }

  function accommodationText(route, choice) {
    if (choice === 'bungalow') return route.bungalow;
    if (choice === 'camp') return route.camp;
    if (choice === 'nature') return route.nature;
    return route.hotel;
  }

  function budgetText(choice) {
    if (choice === 'economic') return t('Ekonomik bütçe: ulaşım, yemek ve konaklama fiyatlarını karşılaştırın. Kamp seçeneği otomatik olarak dayatılmaz.');
    if (choice === 'medium') return t('Orta bütçe: konaklama ve etkinlik fiyatlarını seyahat öncesinde kontrol edin.');
    if (choice === 'comfort') return t('Konforlu bütçe: otel ve ulaşımın hizmet düzeyini ayrıca doğrulayın.');
    if (choice === 'premium') return t('Premium bütçe: yüksek hizmet düzeyi, güncel fiyat ve müsaitlik ayrıca doğrulanmalıdır; doğrulanmış lüks işletme filtresi yoktur.');
    return t('Fiyatlar ve bütçeye göre gerçek işletme filtrelemesi henüz sunulmuyor.');
  }
  function transportText(choice) {
    if (choice === 'car') return t('Kendi aracınız için park olanaklarını, gerçek güzergâhı ve yol koşullarını önceden kontrol edin.');
    if (choice === 'rental') return t('Kiralık araç koşullarını, park imkânını ve gerçek yol süresini önceden doğrulayın.');
    if (choice === 'bus') return t('Otobüs ve ilçe içi bağlantıları ayrı doğrulayın; her gezi noktasına doğrudan sefer olmayabilir.');
    if (choice === 'train') return t('Tren tüm bu rotalara ulaşmaz. İstasyon, sefer ve karayolu aktarmasını ayrıca planlayın.');
    if (choice === 'mixed') return t('Tren, otobüs ve karayolu aktarmalarının güncel durumunu ayrı ayrı kontrol edin.');
    return t('Gideceğiniz her noktanın ulaşım seçeneklerini ve aktarmalarını önceden doğrulayın.');
  }
  function eveningText(travelers, type) {
    if (english) {
      const group = {family:'as a family', couple:'together', friends:'with friends', solo:'at your own pace'}[travelers];
      if (type === 'sea') return 'Choose a short coastal walk or a sunset spot ' + group + '.';
      if (type === 'nature' || type === 'adventure') return 'Rest ' + group + ' after the nature outing and plan a safe return before dark.';
      if (type === 'culture') return 'Take a quiet evening to reflect on the heritage stops ' + group + '.';
      return 'Take a short walk, take photos or rest ' + group + '.';
    }
    var group = travelers === 'family' ? 'ailece' : travelers === 'couple' ? 'birlikte' : travelers === 'friends' ? 'arkadaşlarınızla' : 'kendi temponuzda';
    if (type === 'sea') return 'Sahil boyunca ' + group + ' kısa yürüyüş ya da gün batımı için uygun noktaları değerlendirin.';
    if (type === 'nature' || type === 'adventure') return 'Doğa gezisinden sonra ' + group + ' dinlenin; hava kararmadan güvenli dönüşü planlayın.';
    if (type === 'culture') return 'Tarih ve kültür duraklarını ' + group + ' değerlendirebileceğiniz sakin bir akşam.';
    return 'Günün temposuna göre ' + group + ' kısa yürüyüş, fotoğraf veya dinlenme.';
  }
  function timelineItem(time, title, value) {
    return '<div class="hmtz-day-item"><time>' + escapeHtml(time) + '</time><div><strong>' + escapeHtml(title) + '</strong><span class="hmtz-item-text">' + escapeHtml(value) + '</span></div></div>';
  }
  function routeDayHtml(route, day, opts) {
    var places = Array.isArray(route.places) ? route.places : [];
    var expanded = opts.days <= 6 || day <= 2;
    var typeLabel = labels.type[route.type] || t('Yerel keşif');
    var areaName = config.areas && config.areas[route.area] ? config.areas[route.area] : config.name;
    var html = '<details class="hmtz-day"' + (expanded ? ' open' : '') + '><summary><span class="hmtz-day__number">' + String(day).padStart(2, '0') + '</span><span class="hmtz-day__heading"><strong>' + escapeHtml(route.name) + '</strong><small>' + escapeHtml(areaName) + ' · ' + escapeHtml(t(typeLabel)) + '</small></span><span class="hmtz-day__chevron" aria-hidden="true">+</span></summary><div class="hmtz-day__body"><div class="hmtz-day__timeline">';
    html += timelineItem('08:30', t('Kahvaltı'), route.breakfast);
    html += timelineItem('10:00', t('Sabah gezisi'), '📍 ' + (places[0] || t('Serbest keşif')));
    html += timelineItem('12:30', t('Keşif'), '📍 ' + (places[1] || t('Serbest keşif')));
    html += timelineItem('14:00', t('Öğle yemeği'), '🍽️ ' + route.lunch);
    html += timelineItem('15:30', t('Öğleden sonra'), '📍 ' + (places[2] || t('Serbest keşif')));
    html += timelineItem('19:00', t('Akşam yemeği'), '🍽️ ' + route.dinner);
    html += timelineItem('21:00', t('Akşam programı'), eveningText(opts.travelers, route.type));
    html += timelineItem('22:30', t('Konaklama için örnek saat'), '🏨 ' + accommodationText(route, opts.accommodation));
    html += '</div><div class="hmtz-transport-box"><strong>' + escapeHtml(t('🚗 Ulaşım notu')) + '</strong><span>' + escapeHtml(route.access ? (route.access + ((opts.transport === 'car' || opts.transport === 'rental') ? '' : ' ' + transportText(opts.transport))) : transportText(opts.transport)) + '</span></div></div></details>';
    return html;
  }
  function renderPlan(opts, routes, poolLength) {
    var fullCoverage = opts.days >= poolLength;
    var eyebrow = english
      ? 'YOUR PERSONAL ITINERARY · ' + config.name.toLocaleUpperCase('en-US')
      : 'KİŞİSEL KEŞİF PROGRAMIN · ' + config.name.toLocaleUpperCase('tr-TR');
    var html = '<div class="hmtz-plan-box"><div class="hmtz-plan-head"><div class="hmtz-plan-head__eyebrow">' + escapeHtml(eyebrow) + '</div><h2>' + escapeHtml(opts.days) + t(' günlük yolculuğun hazır.') + '</h2>';
    html += '<p>' + escapeHtml(t('Rotalar mümkün olduğunca aynı ilçede arka arkaya planlandı. Saatler ziyaret veya yol süresi garantisi değil, örnek zaman çizelgesidir.')) + '</p>';
    if (fullCoverage) {
      html += '<p class="hmtz-coverage-note">' + escapeHtml(t('{count} günlük plan mevcut {count} rotanın tamamını içerir; seçimler ilçe içindeki sıralamayı ve öneri notlarını kişiselleştirir. Bazı ortak duraklar tekrar edebilir.').replace(/\{count\}/g, String(poolLength))) + '</p>';
    }
    html += '</div><div class="hmtz-preferences">';
    var fields = [
      [t('Şehir'), config.name], [t('Süre'), opts.days + t(' gün')], [t('Tatil tarzı'), labels.style[opts.style]],
      [t('Konaklama'), labels.accommodation[opts.accommodation]], [t('Bütçe'), labels.budget[opts.budget]],
      [t('Ulaşım'), labels.transport[opts.transport]], [t('Tatil grubu'), labels.travelers[opts.travelers]],
      [t('İlgi alanı'), labels.interest[opts.interest]]
    ];
    fields.forEach(function (item) { html += '<div class="hmtz-preference"><span>' + escapeHtml(item[0]) + '</span><strong>' + escapeHtml(t(item[1])) + '</strong></div>'; });
    html += '</div><div class="hmtz-days-toolbar"><h3>' + escapeHtml(t('Gün gün rotan')) + '</h3>';
    if (opts.days > 6) html += '<button type="button" class="hmtz-expand-toggle" aria-expanded="false">' + escapeHtml(t('Tüm günleri aç')) + '</button>';
    html += '</div><div class="hmtz-day-list">';
    routes.forEach(function (route, index) { html += routeDayHtml(route, index + 1, opts); });
    html += '</div><div class="hmtz-plan-note"><strong>' + escapeHtml(t('Önemli bilgi.')) + '</strong>' + escapeHtml(t(' Bu program kişisel gezi önerisidir. Müze giriş koşulları, tesislerin açık olduğu günler, yürüyüş parkurlarının güvenliği, hava durumu, güncel fiyatlar ve rezervasyonlar ayrıca doğrulanmalıdır. Gerçek yol süreleri hesaplanmaz.'));
    if (opts.style === 'food' || opts.interest === 'food') html += t(' Yeme-içme tercihi yerel çarşı ve bölgeleri öne çıkarır; henüz doğrulanmış restoran veya rezervasyon seçimi sunulmaz.');
    if (opts.accommodation === 'camp' || opts.accommodation === 'bungalow' || opts.accommodation === 'nature') html += t(' İstenen konaklama türünün bu rotada gerçekten mevcut ve müsait olduğu garanti edilmez.');
    html += ' ' + escapeHtml(budgetText(opts.budget));
    html += '</div></div>';
    return html;
  }

  function readConfig() {
    return window.HMT_CITY_PLANNER && typeof window.HMT_CITY_PLANNER === 'object' ? window.HMT_CITY_PLANNER : null;
  }

  function handleSubmit(root) {
    if (root.dataset.hmtzBusy === '1') return;
    var form = root.querySelector('#hmtZPlannerForm');
    var result = root.querySelector('#hmtZPlanResult');
    var announcement = root.querySelector('#hmtZAnnounce');
    if (!form || !result) return;
    root.dataset.hmtzBusy = '1';
    function value(id) { var el = root.querySelector('#' + id); return el ? el.value : ''; }
    var opts = {
      city: value('hmtZCity'),
      days: Math.max(1, Math.min(30, parseInt(value('hmtZDays'), 10) || 1)),
      style: safeChoice('style', value('hmtZStyle')),
      accommodation: safeChoice('accommodation', value('hmtZAccommodation')),
      budget: safeChoice('budget', value('hmtZBudget')),
      transport: safeChoice('transport', value('hmtZTransport')),
      travelers: safeChoice('travelers', value('hmtZTravelers')),
      interest: safeChoice('interest', value('hmtZInterest'))
    };
    var all = config && Array.isArray(config.routes) ? config.routes : [];
    if (!config || opts.city !== config.city || root.dataset.hmtCity !== config.city || !all.length) {
      result.innerHTML = '<p class="hmtz-error">' + escapeHtml(t('Rota verisi şu anda yüklenemedi. Sayfayı yenileyip tekrar deneyin.')) + '</p>';
      result.style.display = 'block';
      if (announcement) announcement.textContent = t('Rota verisi yüklenemedi.');
      root.dataset.hmtzBusy = '0';
      return;
    }
    var selected = selectRoutes(all, opts);
    if (selected.length !== opts.days) {
      result.innerHTML = '<p class="hmtz-error">' + escapeHtml(t('Bu gün sayısı için yeterli rota bulunamadı. Daha kısa bir süre seçebilirsiniz.')) + '</p>';
      result.style.display = 'block';
      if (announcement) announcement.textContent = t('Rota sayısı yeterli değil.');
      root.dataset.hmtzBusy = '0';
      return;
    }
    result.innerHTML = renderPlan(opts, selected, all.length);
    result.style.display = 'block';
    var toggle = result.querySelector('.hmtz-expand-toggle');
    if (toggle) {
      var details = Array.prototype.slice.call(result.querySelectorAll('.hmtz-day'));
      function syncToggle() {
        var allOpen = details.every(function (detail) { return detail.open; });
        toggle.setAttribute('aria-expanded', allOpen ? 'true' : 'false');
        toggle.textContent = allOpen ? t('Tüm günleri kapat') : t('Tüm günleri aç');
      }
      toggle.addEventListener('click', function () {
        var shouldOpen = !details.every(function (detail) { return detail.open; });
        details.forEach(function (detail) { detail.open = shouldOpen; });
        syncToggle();
      });
      details.forEach(function (detail) { detail.addEventListener('toggle', syncToggle); });
      syncToggle();
    }
    if (announcement) announcement.textContent = opts.days + t(' günlük {city} tatil planınız hazır.').replace(/\{city\}/g, config.name);
    try { result.focus({preventScroll:true}); } catch (err) { result.focus(); }
    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    result.scrollIntoView({behavior:reduced ? 'auto' : 'smooth', block:'start'});
    root.dataset.hmtzBusy = '0';
  }

  function bindSubmit() {
    if (window.HMTPlannerSubmitBound) return;
    window.HMTPlannerSubmitBound = true;
    document.addEventListener('submit', function (event) {
      var form = event.target;
      if (!form || form.id !== 'hmtZPlannerForm') return;
      var root = form.closest ? form.closest('.hmtz-planner[data-hmt-holiday-planner="1"]') : null;
      if (!root) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      handleSubmit(root);
    }, true);
  }

  function init() {
    var root = document.querySelector('.hmtz-planner[data-hmt-holiday-planner="1"]');
    if (!root || root.dataset.hmtzReady === '1') return;
    english = root.lang === 'en';
    config = readConfig();
    bindSubmit();
    var status = root.querySelector('#hmtZLoadStatus');
    if (!config || !config.city || !Array.isArray(config.routes)) {
      if (status) status.textContent = t('Rota verisi yüklenemedi.');
      return;
    }
    if (root.dataset.hmtCity !== config.city) {
      if (status) status.textContent = t('Rota verisi yüklenemedi.');
      return;
    }
    var form = root.querySelector('#hmtZPlannerForm');
    var result = root.querySelector('#hmtZPlanResult');
    if (!form || !result) return;
    english = english || config.lang === 'en';
    root.dataset.hmtzReady = '1';
    root.dataset.hmtzBusy = '0';
    if (status) status.textContent = t('Planlayıcı hazır.');
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
