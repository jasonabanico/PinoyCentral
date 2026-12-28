/* Pinoy Central: share buttons, the photo gallery, and making photos smaller before they are uploaded.
   Every page works without this file. */
(function () {
  'use strict';

  // Share buttons (partials/share)
  document.querySelectorAll('[data-copy]').forEach(function (button) {
    var label = button.textContent;
    button.addEventListener('click', function () {
      if (!navigator.clipboard) { window.prompt('Copy this link:', button.dataset.copy); return; }
      navigator.clipboard.writeText(button.dataset.copy).then(function () {
        button.textContent = 'Link copied';
        setTimeout(function () { button.textContent = label; }, 2000);
      }, function () { window.prompt('Copy this link:', button.dataset.copy); });
    });
  });
  if (navigator.share) {
    document.querySelectorAll('[data-share]').forEach(function (button) {
      button.hidden = false;
      button.addEventListener('click', function () {
        navigator.share({ title: document.title, url: button.dataset.share }).catch(function () {});
      });
    });
  }

  // The gallery (partials/gallery): one photo at a time over the page; arrow keys, buttons and Escape.
  document.querySelectorAll('[data-gallery]').forEach(function (gallery) {
    var links = Array.prototype.slice.call(gallery.querySelectorAll('a'));
    var dialog = document.createElement('dialog');
    if (!dialog.showModal) return;
    dialog.className = 'lightbox';
    dialog.setAttribute('aria-label', 'Photos');
    dialog.innerHTML = '<img alt="" /><p></p><button type="button" class="lightbox-close" aria-label="Close">×</button>'
      + '<button type="button" class="lightbox-prev" aria-label="Previous photo">‹</button><button type="button" class="lightbox-next" aria-label="Next photo">›</button>';
    document.body.appendChild(dialog);
    var at = 0;
    function show(i) {
      at = (i + links.length) % links.length;
      dialog.querySelector('img').src = links[at].href;
      dialog.querySelector('img').alt = links[at].querySelector('img').alt;
      dialog.querySelector('p').textContent = [links[at].dataset.caption, (at + 1) + ' of ' + links.length].filter(Boolean).join(' · ');
    }
    links.forEach(function (link, i) {
      link.addEventListener('click', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault(); show(i); dialog.showModal();
      });
    });
    dialog.querySelector('.lightbox-close').addEventListener('click', function () { dialog.close(); });
    dialog.querySelector('.lightbox-prev').addEventListener('click', function () { show(at - 1); });
    dialog.querySelector('.lightbox-next').addEventListener('click', function () { show(at + 1); });
    dialog.addEventListener('click', function (e) { if (e.target === dialog) dialog.close(); });
    dialog.addEventListener('keydown', function (e) {
      if (e.key === 'ArrowLeft') show(at - 1);
      if (e.key === 'ArrowRight') show(at + 1);
    });
  });

  // Photo inputs: shrink to the size the site keeps, so a phone photo uploads quickly and under the server's limit.
  var EDGE = 1600;
  function shrink(file) {
    if (!/^image\/(jpeg|png|webp)$/.test(file.type) || file.size < 400 * 1024) return Promise.resolve(file);
    return createImageBitmap(file, { imageOrientation: 'from-image' }).then(function (bitmap) {
      var scale = Math.min(1, EDGE / Math.max(bitmap.width, bitmap.height));
      var canvas = document.createElement('canvas');
      canvas.width = Math.round(bitmap.width * scale);
      canvas.height = Math.round(bitmap.height * scale);
      canvas.getContext('2d').drawImage(bitmap, 0, 0, canvas.width, canvas.height);
      bitmap.close();
      var type = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
      return new Promise(function (resolve) {
        canvas.toBlob(function (blob) {
          resolve(blob && blob.size < file.size ? new File([blob], file.name.replace(/\.\w+$/, type === 'image/png' ? '.png' : '.jpg'), { type: type }) : file);
        }, type, 0.88);
      });
    }).catch(function () { return file; });
  }
  var working = 0;
  function check(form) {
    var inputs = Array.prototype.slice.call(form.querySelectorAll('input[type=file][data-photos]'));
    var total = 0;
    inputs.forEach(function (i) { Array.prototype.forEach.call(i.files, function (f) { total += f.size; }); i.setCustomValidity(''); });
    var limit = Number(inputs[0].dataset.limit) || Infinity;
    var last = inputs.filter(function (i) { return i.files.length; }).pop();
    if (last && total > limit) {
      last.setCustomValidity('These photos are too big to send together. Add fewer at a time, then save and add the rest.');
      last.reportValidity();
    }
  }
  document.querySelectorAll('input[type=file][data-photos]').forEach(function (input) {
    if (!window.createImageBitmap || !window.DataTransfer) return;
    input.addEventListener('change', function () {
      var files = Array.prototype.slice.call(input.files);
      var buttons = Array.prototype.slice.call(input.form.querySelectorAll('button[type=submit]'));
      working++;
      buttons.forEach(function (b) { b.disabled = true; });
      // One after another: many large photos at once can run a phone out of memory.
      files.reduce(function (before, file) {
        return before.then(function (done) { return shrink(file).then(function (small) { done.push(small); return done; }); });
      }, Promise.resolve([])).then(function (small) {
        var transfer = new DataTransfer();
        small.forEach(function (f) { transfer.items.add(f); });
        input.files = transfer.files;
      }).finally(function () {
        // Another box on the form may still be shrinking its photos.
        if (--working === 0) buttons.forEach(function (b) { b.disabled = false; });
        check(input.form);
      });
    });
  });
})();
