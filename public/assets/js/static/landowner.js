// Static land-owner page: intro copy comes from settings; submit is handled by assets/js/landowner.js.
(function () {
    'use strict';
    var SUV = window.SUVASTU;
    if (!SUV) return;
    SUV.ready.then(function (s) {
        var el = document.querySelector('[data-setting="landowner_intro"]');
        if (el && s.landowner_intro) el.textContent = s.landowner_intro;
    });
})();
