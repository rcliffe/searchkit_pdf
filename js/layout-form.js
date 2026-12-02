(function($, ts) {
  'use strict';

  // Same rules as CRM_SearchkitPdf_BAO_SearchPdfLayout::resolveWidths().
  function resolveWidths(cols) {
    var minAuto = 4, fixedTotal = 0, autoCount = 0, widths = [];
    cols.forEach(function(c) {
      if (c.width === null) { autoCount++; } else { fixedTotal += c.width; }
    });
    var remaining = 100 - fixedTotal;
    if (autoCount && remaining < minAuto * autoCount) {
      var scale = (100 - minAuto * autoCount) / Math.max(fixedTotal, 0.0001);
      cols.forEach(function(c) { widths.push(c.width === null ? minAuto : c.width * scale); });
    }
    else {
      var autoWidth = autoCount ? remaining / autoCount : 0, total = 0;
      cols.forEach(function(c) { var w = c.width === null ? autoWidth : c.width; widths.push(w); total += w; });
      if (total > 0 && Math.abs(total - 100) > 0.01) {
        widths = widths.map(function(w) { return w * 100 / total; });
      }
    }
    return widths;
  }

  function refresh($form) {
    var $rows = $form.find('table.searchkit-pdf-columns tbody tr'),
      cols = [], total = 0;
    $rows.each(function() {
      var $row = $(this),
        included = $row.find('.searchkit-pdf-include input[type=checkbox]').prop('checked'),
        raw = $row.find('input.searchkit-pdf-width').val(),
        width = raw === '' ? null : parseFloat(raw);
      $row.toggleClass('searchkit-pdf-excluded', !included);
      $row.find('input.searchkit-pdf-width, select').prop('disabled', !included);
      if (!included) {
        $row.find('.searchkit-pdf-effective').text('');
        return;
      }
      if (width !== null && !(width > 0)) {
        width = null;
      }
      if (width !== null) {
        total += width;
      }
      cols.push({$row: $row, width: width, label: $row.find('td:nth-child(2) strong').text()});
    });

    $form.find('.searchkit-pdf-total')
      .text(Math.round(total * 10) / 10 + '%')
      .toggleClass('crm-error', total > 100.001);

    var widths = resolveWidths(cols), $bar = $form.find('.searchkit-pdf-preview-bar').empty();
    cols.forEach(function(c, i) {
      var pct = Math.round(widths[i] * 10) / 10;
      c.$row.find('.searchkit-pdf-effective').text(c.width === null ? '≈ ' + pct + '%' : (Math.abs(pct - c.width) > 0.05 ? '→ ' + pct + '%' : ''));
      $('<div class="searchkit-pdf-preview-col"/>')
        .css('width', widths[i] + '%')
        .attr('title', c.label + ': ' + pct + '%')
        .text(c.label)
        .appendTo($bar);
    });
  }

  $(document).on('crmLoad', function(e) {
    var $form = $('form.CRM_SearchkitPdf_Form_Layout', e.target);
    if (!$form.length) {
      return;
    }
    // Disabled inputs are not submitted: re-enable before submit.
    $form.on('submit', function() {
      $form.find('table.searchkit-pdf-columns :disabled').prop('disabled', false);
    });
    $form.on('input change', 'table.searchkit-pdf-columns :input', function() {
      refresh($form);
    });
    refresh($form);
  });

})(CRM.$, CRM.ts('searchkit_pdf'));
