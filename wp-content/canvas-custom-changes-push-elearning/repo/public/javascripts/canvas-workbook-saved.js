/**
 * Custom script: UI tweaks for custom locale, without touching Canvas core files.
 *
 * 1) Take-quiz page: "Quiz saved ..." -> "Workbook saved ..."
 * 2) Files page: "Search for files" -> "Search for Artifacts"
 *
 * Safe: if the text format changes, it just does nothing.
 */
(function () {
  function fixQuizSaved() {
    var el = document.getElementById('last_saved_indicator');
    if (!el) return;

    function replaceSaved() {
      var t = el.textContent || '';
      if (!t) return;

      // Handle various possible wordings
      t = t.replace(/Quiz saved/g, 'Workbook saved');
      t = t.replace(/quiz saved/g, 'workbook saved');
      t = t.replace(/Saved at/g, 'Workbook saved at');

      el.textContent = t;
    }

    // Initial attempt
    replaceSaved();

    // React to later changes from Canvas autosave JS
    try {
      var obs = new MutationObserver(replaceSaved);
      obs.observe(el, { characterData: true, childList: true, subtree: true });
    } catch (e) {
      // Ignore if MutationObserver not available
    }

    // Fallback polling for safety
    var iv = setInterval(replaceSaved, 200);
    setTimeout(function () {
      clearInterval(iv);
    }, 20000);
  }

  function fixFilesSearch() {
    // Replace placeholder/aria-label "Search for files" -> "Search for Artifacts"
    var inputs = document.querySelectorAll('input[placeholder="Search for files"]');
    inputs.forEach(function (el) {
      el.placeholder = 'Search for Workbooks';
      el.setAttribute('aria-label', 'Search for Workbooks');
    });
  }

  function run() {
    fixQuizSaved();
    fixFilesSearch();

    // Files toolbar can be rendered later or when navigating without full reload,
    // so keep retrying periodically.
    setInterval(fixFilesSearch, 1000);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', run);
  } else {
    run();
  }
})();
