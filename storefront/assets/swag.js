(function () {
  'use strict';

  var API = (window.GRAVMUD_SWAG_API_BASE || '/api/swag-store') + '/catalog';
  var goggrav = window.GRAVMUD_SWAG_THEME === 'goggrav' || document.body.classList.contains('gg-body');

  function esc(s) {
    return String(s)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function plainExcerpt(html, maxLen) {
    maxLen = maxLen || 180;
    if (!html) return '';
    var el = document.createElement('div');
    el.innerHTML = String(html);
    var text = (el.textContent || el.innerText || '').replace(/\s+/g, ' ').trim();
    if (text.length <= maxLen) return text;
    var cut = text.slice(0, maxLen);
    var last = cut.lastIndexOf(' ');
    if (last > maxLen * 0.6) cut = cut.slice(0, last);
    return cut + '…';
  }

  function previewImages(p) {
    var list = [];
    if (Array.isArray(p.images)) {
      p.images.forEach(function (u) { if (u) list.push(String(u)); });
    }
    if (!list.length && p.image) list.push(String(p.image));
    return list.slice(0, 4);
  }

  function cardImgHtml(p) {
    var imgs = previewImages(p);
    if (!imgs.length) return '';
    var cells = imgs.map(function (u) {
      return '<img src="' + esc(u) + '" alt="" loading="lazy">';
    }).join('');

    if (goggrav) {
      return (
        '<div class="gg-merch-thumb gg-merch-thumb--hover">' +
        '<img src="' + esc(imgs[0]) + '" alt="" loading="lazy">' +
        '<div class="gg-merch-preview" aria-hidden="true"><div class="gg-merch-preview-grid">' + cells + '</div></div>' +
        '</div>'
      );
    }

    return (
      '<div class="swag-card-img swag-card-img--hover">' +
      '<img src="' + esc(imgs[0]) + '" alt="" loading="lazy">' +
      '<div class="swag-preview" aria-hidden="true"><div class="swag-preview-grid">' + cells + '</div></div>' +
      '</div>'
    );
  }

  function cardActionsHtml(p, storeUrl) {
    var price = p.priceLabel
      ? (goggrav
        ? '<span class="gg-price">' + esc(p.priceLabel) + '</span>'
        : '<span class="swag-price">' + esc(p.priceLabel) + '</span>')
      : '';
    var href = p.buyUrl || storeUrl || '';
    var buy = href
      ? (goggrav
        ? '<a class="gg-btn primary gg-btn--sm gg-merch-buy" href="' + esc(href) + '" target="_blank" rel="noopener sponsored">Buy now</a>'
        : '<a class="swag-buy" href="' + esc(href) + '" target="_blank" rel="noopener sponsored">Buy now</a>')
      : '';
    if (!price && !buy) return '';
    var wrapClass = goggrav ? 'gg-merch-actions' : 'swag-card-actions';
    return '<div class="' + wrapClass + '">' + price + buy + '</div>';
  }

  function renderCard(p, storeUrl) {
    var img = cardImgHtml(p);
    if (goggrav) {
      return (
        '<article class="gg-merch-card">' + img +
        '<h3>' + esc(p.title) + '</h3>' +
        '<p>' + esc(plainExcerpt(p.description || '')) + '</p>' +
        cardActionsHtml(p, storeUrl) +
        '</article>'
      );
    }
    return (
      '<article class="swag-card">' + img +
      '<div class="swag-card-body"><h2>' + esc(p.title) + '</h2>' +
      '<p>' + esc(plainExcerpt(p.description || '')) + '</p>' +
      cardActionsHtml(p, storeUrl) +
      '</div></article>'
    );
  }

  fetch(API, { headers: { Accept: 'application/json' } })
    .then(function (r) { return r.json(); })
    .then(function (data) {
      if (!data.ok) throw new Error(data.error || 'Catalog failed');
      var note = document.getElementById('swag-share-note');
      if (note && data.gravSharePercent) {
        note.textContent = data.gravSharePercent + '% of net profit pledged to Grav on campaign merch. ' + (data.gravShareNote || '');
        note.hidden = false;
      }
      var grid = document.getElementById('swag-grid');
      var products = data.products || [];
      if (!products.length) {
        grid.textContent = 'No products yet — connect Printify and POST /api/swag-store/sync';
        return;
      }
      grid.innerHTML = products.map(function (p) {
        return renderCard(p, data.storeUrl || '');
      }).join('');
    })
    .catch(function (e) {
      document.getElementById('swag-grid').textContent = e.message;
    });
})();
