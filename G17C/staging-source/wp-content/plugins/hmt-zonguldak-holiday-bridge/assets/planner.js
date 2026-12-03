(function () {
  'use strict';

  // Zonguldak only. All route data is local and editorial; no external calls, fares or booking claims.
  var areaOrder = ['merkez', 'kozlu', 'kilimli', 'caycuma', 'gokcebey', 'devrek', 'eregli', 'alapli'];
  var areaNames = {
    merkez:'Zonguldak Merkez', kozlu:'Kozlu', kilimli:'Kilimli',
    caycuma:'Çaycuma ve Filyos', gokcebey:'Gökçebey', devrek:'Devrek',
    eregli:'Kdz. Ereğli', alapli:'Alaplı'
  };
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
    return words.some(function (s) { return text.indexOf(s) !== -1; });
  }

  function scoreRoute(route, opts) {
    var score = 0, type = route.type;
    var haystack = normalizeText(route.name + ' ' + (route.places || []).join(' '));
    switch (opts.style) {
      case 'nature': score += type === 'nature' ? 32 : type === 'adventure' ? 28 : type === 'sea' ? 12 : type === 'mixed' ? 3 : -12; break;
      case 'culture': score += type === 'culture' ? 34 : type === 'mixed' ? 8 : -10; break;
      case 'relax': score += type === 'sea' ? 28 : type === 'nature' ? 22 : type === 'adventure' ? -12 : 2; break;
      case 'food':
        // No verified restaurant/price records yet: prefer public markets and cultural food stops, not invented restaurants.
        score += containsAny(haystack, ['lezzet', 'pazar', 'çarşı', 'çarşısı']) ? 23 : 0;
        score += type === 'mixed' ? 6 : 0;
        break;
      default: break;
    }
    switch (opts.interest) {
      case 'nature': score += type === 'nature' ? 27 : type === 'adventure' ? 20 : 0; if (containsAny(haystack, ['şelale', 'orman', 'yayla', 'mağara'])) score += 7; break;
      case 'sea': score += type === 'sea' ? 30 : 0; if (containsAny(haystack, ['sahil', 'plaj', 'filyos'])) score += 9; break;
      case 'history': score += type === 'culture' ? 28 : 0; if (containsAny(haystack, ['antik', 'müze', 'kale', 'tarih'])) score += 8; break;
      case 'food': if (containsAny(haystack, ['lezzet', 'pazar', 'çarşı'])) score += 28; if (type === 'mixed') score += 7; break;
      case 'adventure': score += type === 'adventure' ? 29 : type === 'nature' ? 9 : 0; if (containsAny(haystack, ['kanyon', 'şelale', 'yayla'])) score += 8; break;
      case 'photo': score += type === 'sea' || type === 'nature' ? 14 : 4; if (containsAny(haystack, ['manzara', 'fener', 'kale', 'sahil'])) score += 9; break;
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
    // Keep district blocks together. Unlike 0.2.0, retain the user's theme preference WITHIN each block.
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
  let english = false;
  const englishText = {
    "Maden Müzesi ve Kent Tarihi": "Mining Museum and City History",
    "Fener ve Varagel Tarih Yolu": "The Lighthouse and Varagel Heritage Trail",
    "Gökgöl Mağarası ve Jeoloji": "Gökgöl Cave and Geology",
    "Harmankaya Şelaleleri Doğa Günü": "A Nature Day at Harmankaya Waterfalls",
    "Kapuz ve Fener Sahili": "Kapuz Beach and the Lighthouse Coast",
    "Uzunmehmet ve Liman Kültürü": "Uzunmehmet and Port Heritage",
    "Cehennemağzı Mağaraları": "Cehennemağzı Caves",
    "Alemdar Müze Gemisi ve Sahil": "Alemdar Museum Ship and the Coast",
    "Ereğli Kalesi ve Anıtlar": "Ereğli Castle and Monuments",
    "Ereğli Müzeler Günü": "A Day at Ereğli’s Museums",
    "Balı Su Kemerleri Kültür Rotası": "Balı Aqueducts Heritage Route",
    "Ereğli Sahil ve Fotoğraf": "Ereğli Waterfront and Photography",
    "Filyos Antik Kent ve Kale": "Ancient Filyos and its Castle",
    "Filyos Kuşları ve Doğa": "Birdlife and Nature in Filyos",
    "Göldağı Tabiat Parkı": "Göldağı Nature Park",
    "Filyos Roma İzleri": "Roman Heritage in Filyos",
    "Çaycuma Kent ve Vadi": "Çaycuma Town and Valley",
    "Devrek Baston Sanatı": "Devrek Walking Stick Craft",
    "Madencioğlu Şelalesi ve Orman": "Madencioğlu Waterfall and Forest",
    "Bostandüzü Doğa Rotası": "Bostandüzü Nature Route",
    "Devrek Kültür ve Lezzet": "Devrek Culture and Local Food",
    "Çanakçılar Müzesi ve Gökçebey": "Çanakçılar Museum and Gökçebey",
    "Herkime Evleri ve Köy Yaşamı": "Herkime Houses and Village Life",
    "Süzek Kanyonu Doğa Deneyimi": "A Nature Trip to Süzek Canyon",
    "Gökçebey Irmak ve Orman": "Gökçebey River and Forest",
    "Gümeli Kadim Porsuk Ağacı": "The Ancient Gümeli Yew",
    "Bölüklü ve Bacaklı Yaylaları": "Bölüklü and Bacaklı Highlands",
    "Alaplı Sahil ve Irmak": "Alaplı Coast and River",
    "Türkali ve Göbü Plajları": "Türkali and Göbü Beaches",
    "Ilıksu ve Değirmenağzı": "Ilıksu and Değirmenağzı",
    "Zonguldak Maden Müzesi": "Zonguldak Mining Museum",
    "Uzunmehmet Anıtı": "Uzunmehmet Monument",
    "Zonguldak kent merkezi": "Zonguldak city centre",
    "Zonguldak Feneri": "Zonguldak Lighthouse",
    "Fener Gezi Yolu": "Lighthouse Walking Trail",
    "Varagel Tüneli çevresi": "Area around the Varagel Tunnel",
    "Gökgöl Mağarası": "Gökgöl Cave",
    "Maden Müzesi çevresi": "Area around the Mining Museum",
    "Zonguldak kent manzaraları": "Views across Zonguldak",
    "Harmankaya Şelaleleri": "Harmankaya Waterfalls",
    "Elvanpazarcık doğa çevresi": "Countryside near Elvanpazarcık",
    "Kent Ormanı": "City Forest",
    "Kapuz Plajı": "Kapuz Beach",
    "Fener Bölgesi": "Lighthouse district",
    "Zonguldak sahil hattı": "Zonguldak coastline",
    "Şarjöman Rapid İskelesi çevresi": "Area around the Şarjöman Rapid Pier",
    "Kdz. Ereğli Müzesi": "Karadeniz Ereğli Museum",
    "Bozhane kıyısı": "Bozhane waterfront",
    "Alemdar Gezi Müzesi": "Alemdar Museum Ship",
    "Bozhane ve Fetih Çınarları": "Bozhane and the Fetih Plane Trees",
    "Kdz. Ereğli sahili": "Karadeniz Ereğli waterfront",
    "Kdz. Ereğli Kalesi": "Karadeniz Ereğli Castle",
    "Krispos Anıt Mezarı": "Krispos Monumental Tomb",
    "Ereğli tarihî kent çevresi": "Ereğli’s historic centre",
    "Kdz. Ereğli Oyuncak Müzesi": "Karadeniz Ereğli Toy Museum",
    "Kdz. Ereğli Belediyesi Kent Müzesi": "Karadeniz Ereğli Municipal City Museum",
    "Balı Su Kemerleri": "Balı Aqueducts",
    "Balı Köyü çevresi": "Area around Balı Village",
    "Kdz. Ereğli merkez": "Central Karadeniz Ereğli",
    "Bozhane sahili": "Bozhane waterfront",
    "Alemdar Gezi Müzesi çevresi": "Area around the Alemdar Museum Ship",
    "Fetih Çınarları": "Fetih Plane Trees",
    "Filyos Tieion Antik Kenti": "Ancient Tieion in Filyos",
    "Filyos Kalesi": "Filyos Castle",
    "Filyos sahili": "Filyos waterfront",
    "Filyos Kuş Cenneti çevresi": "Area around Filyos Bird Sanctuary",
    "Filyos Çayı kıyısı": "Banks of the Filyos River",
    "Filyos sahil hattı": "Filyos coastline",
    "Çaycuma merkez": "Central Çaycuma",
    "Filyos Çayı çevresi": "Area around the Filyos River",
    "Tios Antik Tiyatro çevresi": "Area around the ancient theatre at Tios",
    "Çaycuma kent merkezi": "Çaycuma town centre",
    "Çaycuma yerel pazar çevresi": "Area around Çaycuma’s local market",
    "Devrek Bastoncular Çarşısı": "Devrek Walking Stick Market",
    "Devrek merkez": "Central Devrek",
    "Devrek el sanatları dükkânları": "Devrek craft shops",
    "Madencioğlu Şelalesi": "Madencioğlu Waterfall",
    "Devrek orman çevresi": "Forests around Devrek",
    "Bostandüzü Ormaniçi Dinlenme Alanı": "Bostandüzü Forest Recreation Area",
    "Devrek ilçe merkezi": "Devrek district centre",
    "Bostandüzü doğa çevresi": "Countryside around Bostandüzü",
    "Çanakçılar A.Ş. Özel Müzesi": "Çanakçılar Private Museum",
    "Gökçebey ilçe merkezi": "Gökçebey district centre",
    "Gökçebey yerel yaşam alanları": "Local neighbourhoods in Gökçebey",
    "Herkime Evleri": "Herkime Houses",
    "Herkime Köyü": "Herkime Village",
    "Gökçebey merkez": "Central Gökçebey",
    "Süzek Kanyonu Macera Parkuru": "Süzek Canyon Adventure Trail",
    "Gökçebey orman manzaraları": "Forest views around Gökçebey",
    "Filyos Irmağı çevresi": "Area around the Filyos River",
    "Gökçebey ormanlık alanları": "Woodlands around Gökçebey",
    "Gümeli Anıt Porsuk Ağacı": "Gümeli Monumental Yew",
    "Gümeli Tabiat Anıtı çevresi": "Area around Gümeli Natural Monument",
    "Gümeli yerleşimi": "Gümeli village",
    "Bölüklü Yayla": "Bölüklü Highland",
    "Bacaklı Yayla": "Bacaklı Highland",
    "Gümeli yayla çevresi": "Gümeli highlands",
    "Alaplı sahil hattı": "Alaplı coastline",
    "Alaplı Irmağı çevresi": "Area around the Alaplı River",
    "Alaplı Belediye Plaj Tesisleri": "Alaplı Municipal Beach Facilities",
    "Türkali Plajı": "Türkali Beach",
    "Göbü Plajı": "Göbü Beach",
    "Kilimli sahili": "Kilimli waterfront",
    "Ilıksu Plajı": "Ilıksu Beach",
    "Değirmenağzı Plajı": "Değirmenağzı Beach",
    "Kozlu sahil hattı": "Kozlu waterfront",
    "Zonguldak merkezde kahvaltı": "Breakfast in central Zonguldak",
    "Merkezde yöresel yemek seçenekleri": "Local lunch options in central Zonguldak",
    "Zonguldak merkezde akşam yemeği": "Dinner in central Zonguldak",
    "Zonguldak merkezindeki konaklama seçenekleri": "Accommodation options in central Zonguldak",
    "Merkez çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around central Zonguldak",
    "Merkez çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around central Zonguldak",
    "Merkez çevresinde doğa konaklaması alternatifleri": "Nature stays around central Zonguldak",
    "Kdz. Ereğli’de kahvaltı": "Breakfast in Karadeniz Ereğli",
    "Ereğli merkezde öğle yemeği": "Lunch in central Ereğli",
    "Ereğli sahilinde akşam yemeği": "Dinner on the Ereğli waterfront",
    "Kdz. Ereğli konaklama seçenekleri": "Accommodation options in Karadeniz Ereğli",
    "Eregli çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Ereğli",
    "Eregli çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Ereğli",
    "Eregli çevresinde doğa konaklaması alternatifleri": "Nature stays around Ereğli",
    "Çaycuma / Filyos çevresinde kahvaltı": "Breakfast around Çaycuma or Filyos",
    "Çaycuma – Filyos çevresinde öğle yemeği": "Lunch around Çaycuma or Filyos",
    "Çaycuma veya Filyos’ta akşam yemeği": "Dinner in Çaycuma or Filyos",
    "Çaycuma / Filyos konaklama seçenekleri": "Accommodation options in Çaycuma or Filyos",
    "Caycuma çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Çaycuma",
    "Caycuma çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Çaycuma",
    "Caycuma çevresinde doğa konaklaması alternatifleri": "Nature stays around Çaycuma",
    "Devrek merkezde kahvaltı": "Breakfast in central Devrek",
    "Devrek’te yöresel öğle yemeği": "A local lunch in Devrek",
    "Devrek merkezde akşam yemeği": "Dinner in central Devrek",
    "Devrek çevresinde konaklama seçenekleri": "Accommodation options around Devrek",
    "Devrek çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Devrek",
    "Devrek çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Devrek",
    "Devrek çevresinde doğa konaklaması alternatifleri": "Nature stays around Devrek",
    "Gökçebey’de kahvaltı": "Breakfast in Gökçebey",
    "Gökçebey merkezde öğle yemeği": "Lunch in central Gökçebey",
    "Gökçebey’de akşam yemeği": "Dinner in Gökçebey",
    "Gökçebey çevresi konaklama seçenekleri": "Accommodation options around Gökçebey",
    "Gokcebey çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Gökçebey",
    "Gokcebey çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Gökçebey",
    "Gokcebey çevresinde doğa konaklaması alternatifleri": "Nature stays around Gökçebey",
    "Alaplı’da kahvaltı": "Breakfast in Alaplı",
    "Alaplı’da öğle yemeği": "Lunch in Alaplı",
    "Alaplı’da akşam yemeği": "Dinner in Alaplı",
    "Alaplı / Ereğli çevresinde konaklama seçenekleri": "Accommodation options around Alaplı or Ereğli",
    "Alapli çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Alaplı",
    "Alapli çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Alaplı",
    "Alapli çevresinde doğa konaklaması alternatifleri": "Nature stays around Alaplı",
    "Kilimli çevresinde kahvaltı": "Breakfast around Kilimli",
    "Türkali / Göbü çevresinde öğle yemeği": "Lunch around Türkali or Göbü",
    "Kilimli’de akşam yemeği": "Dinner in Kilimli",
    "Kilimli / Zonguldak çevresinde konaklama seçenekleri": "Accommodation options around Kilimli or Zonguldak",
    "Kilimli çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Kilimli",
    "Kilimli çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Kilimli",
    "Kilimli çevresinde doğa konaklaması alternatifleri": "Nature stays around Kilimli",
    "Kozlu’da kahvaltı": "Breakfast in Kozlu",
    "Kozlu sahil çevresinde öğle yemeği": "Lunch on the Kozlu waterfront",
    "Kozlu’da akşam yemeği": "Dinner in Kozlu",
    "Kozlu / Zonguldak konaklama seçenekleri": "Accommodation options in Kozlu or Zonguldak",
    "Kozlu çevresinde uygunluk teyitli bungalov alternatifleri": "Check bungalow availability around Kozlu",
    "Kozlu çevresinde izinli kamp alanlarını kontrol edin": "Check for permitted campsites around Kozlu",
    "Kozlu çevresinde doğa konaklaması alternatifleri": "Nature stays around Kozlu",
    "Zonguldak Merkez": "Central Zonguldak",
    "Çaycuma ve Filyos": "Çaycuma and Filyos",
    "Kdz. Ereğli": "Karadeniz Ereğli",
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
    "KİŞİSEL KEŞİF PROGRAMIN · ZONGULDAK": "YOUR PERSONAL ITINERARY · ZONGULDAK",
    " günlük yolculuğun hazır.": " days of travel are ready.",
    "Rotalar mümkün olduğunca aynı ilçede arka arkaya planlandı. Saatler ziyaret veya yol süresi garantisi değil, örnek zaman çizelgesidir.": "Routes in the same district are grouped where possible. Times are a suggested schedule. Check opening hours and travel times separately.",
    "30 günlük plan mevcut 30 rotanın tamamını içerir; seçimler ilçe içindeki sıralamayı ve öneri notlarını kişiselleştirir. Bazı ortak duraklar tekrar edebilir.": "The 30-day plan includes all 30 routes. Your choices affect the order within each district and the advice shown. Some stops may appear more than once.",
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
    " günlük Zonguldak tatil planınız hazır.": " days of your Zonguldak trip are ready.",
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
  function t(value) {
    return english && Object.prototype.hasOwnProperty.call(englishText, value) ? englishText[value] : value;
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
    var html = '<details class="hmtz-day"' + (expanded ? ' open' : '') + '><summary><span class="hmtz-day__number">' + String(day).padStart(2, '0') + '</span><span class="hmtz-day__heading"><strong>' + escapeHtml(t(route.name)) + '</strong><small>' + escapeHtml(t(areaNames[route.area] || 'Zonguldak')) + ' · ' + escapeHtml(t(typeLabel)) + '</small></span><span class="hmtz-day__chevron" aria-hidden="true">+</span></summary><div class="hmtz-day__body"><div class="hmtz-day__timeline">';
    html += timelineItem('08:30', t('Kahvaltı'), t(route.breakfast));
    html += timelineItem('10:00', t('Sabah gezisi'), '📍 ' + t(places[0] || 'Serbest keşif'));
    html += timelineItem('12:30', t('Keşif'), '📍 ' + t(places[1] || 'Serbest keşif'));
    html += timelineItem('14:00', t('Öğle yemeği'), '🍽️ ' + t(route.lunch));
    html += timelineItem('15:30', t('Öğleden sonra'), '📍 ' + t(places[2] || 'Serbest keşif'));
    html += timelineItem('19:00', t('Akşam yemeği'), '🍽️ ' + t(route.dinner));
    html += timelineItem('21:00', t('Akşam programı'), eveningText(opts.travelers, route.type));
    html += timelineItem('22:30', t('Konaklama için örnek saat'), '🏨 ' + t(accommodationText(route, opts.accommodation)));
    html += '</div><div class="hmtz-transport-box"><strong>' + escapeHtml(t('🚗 Ulaşım notu')) + '</strong><span>' + escapeHtml(transportText(opts.transport)) + '</span></div></div></details>';
    return html;
  }
  function renderPlan(opts, routes, poolLength) {
    var fullCoverage = opts.days >= poolLength;
    var html = '<div class="hmtz-plan-box"><div class="hmtz-plan-head"><div class="hmtz-plan-head__eyebrow">' + escapeHtml(t('KİŞİSEL KEŞİF PROGRAMIN · ZONGULDAK')) + '</div><h2>' + escapeHtml(opts.days) + t(' günlük yolculuğun hazır.') + '</h2>';
    html += '<p>' + escapeHtml(t('Rotalar mümkün olduğunca aynı ilçede arka arkaya planlandı. Saatler ziyaret veya yol süresi garantisi değil, örnek zaman çizelgesidir.')) + '</p>';
    if (fullCoverage) html += '<p class="hmtz-coverage-note">' + escapeHtml(t('30 günlük plan mevcut 30 rotanın tamamını içerir; seçimler ilçe içindeki sıralamayı ve öneri notlarını kişiselleştirir. Bazı ortak duraklar tekrar edebilir.')) + '</p>';
    html += '</div><div class="hmtz-preferences">';
    var fields = [
      [t('Şehir'),'Zonguldak'], [t('Süre'),opts.days + t(' gün')], [t('Tatil tarzı'),labels.style[opts.style]],
      [t('Konaklama'),labels.accommodation[opts.accommodation]], [t('Bütçe'),labels.budget[opts.budget]],
      [t('Ulaşım'),labels.transport[opts.transport]], [t('Tatil grubu'),labels.travelers[opts.travelers]],
      [t('İlgi alanı'),labels.interest[opts.interest]]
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

  function init() {
    var root = document.querySelector('.hmtz-planner[data-hmt-zonguldak-planner="1"]');
    if (!root || root.dataset.hmtzReady === '1') return;
    var form = root.querySelector('#hmtZPlannerForm');
    var result = root.querySelector('#hmtZPlanResult');
    var announcement = root.querySelector('#hmtZAnnounce');
    if (!form || !result) return;
    english = root.lang === 'en';
    root.dataset.hmtzReady = '1';
    var status = root.querySelector('#hmtZLoadStatus');
    if (status) status.textContent = t('Planlayıcı hazır.');
    form.addEventListener('submit', function (event) {
      event.preventDefault();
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
      var all = Array.isArray(window.HMTZ_PILOT_ROUTES) ? window.HMTZ_PILOT_ROUTES : [];
      if (opts.city !== 'Zonguldak' || !all.length) {
        result.innerHTML = '<p class="hmtz-error">' + escapeHtml(t('Rota verisi şu anda yüklenemedi. Sayfayı yenileyip tekrar deneyin.')) + '</p>';
        result.style.display = 'block';
        if (announcement) announcement.textContent = t('Rota verisi yüklenemedi.');
        return;
      }
      var selected = selectRoutes(all, opts);
      if (selected.length !== opts.days) {
        result.innerHTML = '<p class="hmtz-error">' + escapeHtml(t('Bu gün sayısı için yeterli rota bulunamadı. Daha kısa bir süre seçebilirsiniz.')) + '</p>';
        result.style.display = 'block';
        if (announcement) announcement.textContent = t('Rota sayısı yeterli değil.');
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
      if (announcement) announcement.textContent = opts.days + t(' günlük Zonguldak tatil planınız hazır.');
      try { result.focus({preventScroll:true}); } catch (err) { result.focus(); }
      var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
      result.scrollIntoView({behavior:reduced ? 'auto' : 'smooth', block:'start'});
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
  else init();
})();
