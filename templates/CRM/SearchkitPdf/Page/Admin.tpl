<div class="crm-container" id="searchkit-pdf-admin">
  <div class="help">
    {ts domain="searchkit_pdf"}Set up PDF reports for SearchKit displays: page size, orientation and the width of each column. Once a display has a layout, "Download PDF Report" appears in its Actions menu (if actions are enabled), and the report can be downloaded directly from the link below.{/ts}
  </div>

  <div class="action-link">
    <a class="button" href="{$addUrl}">{icon icon="fa-plus-circle"}{/icon} {ts domain="searchkit_pdf"}Add PDF layout{/ts}</a>
  </div>

  {if $rows}
    <table class="display row-highlight">
      <thead>
        <tr>
          <th>{ts domain="searchkit_pdf"}Report{/ts}</th>
          <th>{ts domain="searchkit_pdf"}Search / display{/ts}</th>
          <th>{ts domain="searchkit_pdf"}Page{/ts}</th>
          <th>{ts domain="searchkit_pdf"}Columns{/ts}</th>
          <th>{ts domain="searchkit_pdf"}Direct link{/ts}</th>
          <th></th>
        </tr>
      </thead>
      <tbody>
        {foreach from=$rows item=row}
          <tr class="{cycle values="odd-row,even-row"}">
            <td><strong>{$row.title|escape}</strong></td>
            <td><a href="{$row.search_url}">{$row.search|escape}</a><br><span class="description">{$row.display|escape}</span></td>
            <td>{$row.page|escape}</td>
            <td>{$row.columns|escape}</td>
            <td><code>{$row.download_path|escape}</code></td>
            <td class="nowrap">
              <a class="action-item crm-hover-button" href="{$row.download_url}">{icon icon="fa-file-pdf"}{/icon} {ts domain="searchkit_pdf"}Download{/ts}</a>
              <a class="action-item crm-hover-button" href="{$row.edit_url}">{ts domain="searchkit_pdf"}Edit{/ts}</a>
              <a class="action-item crm-hover-button crm-popup small-popup" href="{$row.delete_url}">{ts domain="searchkit_pdf"}Delete{/ts}</a>
            </td>
          </tr>
        {/foreach}
      </tbody>
    </table>
  {else}
    <div class="messages status no-popup">
      {icon icon="fa-info-circle"}{/icon} {ts domain="searchkit_pdf"}No PDF layouts have been set up yet.{/ts}
    </div>
  {/if}
</div>
{literal}
<script type="text/javascript">
  CRM.$(function($) {
    $('#searchkit-pdf-admin').on('crmPopupFormSuccess', '.crm-popup', function() {
      window.location.reload();
    });
  });
</script>
{/literal}
