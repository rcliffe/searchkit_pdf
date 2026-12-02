(function(angular, $) {
  'use strict';

  angular.module('searchkitPdf').controller('searchkitPdfTask', function($scope, $http, searchTaskBaseTrait, $timeout, $interval) {
    const ts = $scope.ts = CRM.ts('searchkit_pdf'),
      // Combine this controller with model properties (ids, entity, entityInfo) and searchTaskBaseTrait
      ctrl = angular.extend(this, $scope.model, searchTaskBaseTrait);

    this.entityTitle = this.getEntityTitle();
    this.progress = null;
    this.error = null;

    this.download = function() {
      ctrl.run = true;
      ctrl.error = null;
      ctrl.progress = 0;
      $('div.ui-dialog').last().find('.ui-dialog-titlebar .ui-button').hide();
      const incrementer = $interval(function() {
        if (ctrl.progress < 90) {
          ctrl.progress += 10;
        }
      }, 1000);
      const apiParams = ctrl.taskManager.getApiParams();
      delete apiParams.return;
      delete apiParams.limit;
      apiParams.filters.id = ctrl.ids && ctrl.ids.length ? ctrl.ids : null;
      const httpConfig = {
        responseType: 'arraybuffer',
        headers: {'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded'}
      };
      $http.post(CRM.url('civicrm/ajax/api4/SearchPdfLayout/download'), $.param({
        params: JSON.stringify(apiParams)
      }), httpConfig)
        .then(function(response) {
          $interval.cancel(incrementer);
          ctrl.progress = 100;
          const blob = new Blob([response.data], {type: 'application/pdf'}),
            a = document.createElement('a'),
            url = a.href = window.URL.createObjectURL(blob),
            fileName = getFileName(response.headers('Content-Disposition'));
          a.download = fileName;
          document.body.appendChild(a);
          a.click();
          a.remove();
          window.URL.revokeObjectURL(url);
          $timeout(function() {
            CRM.alert(ts('%1 has been downloaded to your computer.', {1: fileName}), ts('Download Complete'), 'success');
            ctrl.cancel();
          }, 1000);
        }, function(response) {
          $interval.cancel(incrementer);
          ctrl.progress = null;
          ctrl.run = false;
          let message = ts('The PDF could not be generated.');
          try {
            const body = JSON.parse(new TextDecoder().decode(response.data));
            message = body.error_message || message;
          } catch (e) {}
          ctrl.error = message;
          $('div.ui-dialog').last().find('.ui-dialog-titlebar .ui-button').show();
        });
    };

    function getFileName(contentDisposition) {
      const utf8 = /filename\*=utf-8''([\w%\-\.]+)(?:; ?|$)/i,
        ascii = /filename=(["']?)(.*?[^\\])\1(?:; ?|$)/;
      if (contentDisposition) {
        if (utf8.test(contentDisposition)) {
          return decodeURIComponent(utf8.exec(contentDisposition)[1]);
        }
        const m = ascii.exec(contentDisposition);
        if (m && m[2]) {
          return m[2];
        }
      }
      return (ctrl.entityTitle || 'report') + '.pdf';
    }
  });
})(angular, CRM.$);
