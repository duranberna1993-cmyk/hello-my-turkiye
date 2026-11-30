/* Districts stay within their province page; no district pages or unverified filtering. */
(function () {
  'use strict';
  document.addEventListener('click', function (event) {
    var button = event.target.closest('.hmtip__district[data-hmt-district]');
    if (!button) return;
    var root = button.closest('.hmtip');
    if (!root) return;
    var buttons = root.querySelectorAll('.hmtip__district[data-hmt-district]');
    for (var i = 0; i < buttons.length; i++) buttons[i].setAttribute('aria-pressed', buttons[i] === button ? 'true' : 'false');
    var note = root.querySelector('.hmtip__districtnote');
    if (!note) return;
    var english = root.getAttribute('lang') === 'en';
    var district = button.getAttribute('data-hmt-district');
    var results = root.querySelectorAll('.hmtip__districtresult[data-hmt-result-district]');
    var shown = 0;
    for (var j = 0; j < results.length; j++) {
      var match = results[j].getAttribute('data-hmt-result-district') === district;
      results[j].hidden = !match;
      if (match) shown++;
    }
    var resultNote = root.querySelector('.hmtip__districtresultnote');
    if (resultNote) resultNote.textContent = shown ? (english ? 'Verified services for ' : 'Doğrulanmış hizmetler: ') + district : (english ? 'No verified district services are available yet.' : 'Bu ilçe için henüz doğrulanmış hizmet kaydı yok.');
    note.textContent = english ? 'Selected district: ' + district + '. Topic cards cover the whole province.' : 'Seçilen ilçe: ' + district + '. Konu kartları il genelini kapsar.';
  });
}());
