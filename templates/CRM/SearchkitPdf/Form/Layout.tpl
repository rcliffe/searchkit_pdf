<div class="crm-block crm-form-block searchkit-pdf-form">
  {if $deleteMessage}
    <div class="messages status no-popup">{icon icon="fa-info-circle"}{/icon} {$deleteMessage}</div>
  {else}
    <h3>{ts domain="searchkit_pdf"}Report{/ts}</h3>
    <table class="form-layout-compressed">
      <tr>
        <td class="label">{if $isAdd}{$form.search_display_id.label}{else}{ts domain="searchkit_pdf"}Search display{/ts}{/if}</td>
        <td>
          {if $isAdd}
            {$form.search_display_id.html}
            <div class="description">{ts domain="searchkit_pdf"}Choose the SearchKit display to print. Its columns, filters and sorting are used.{/ts}</div>
          {else}
            <strong>{$displayLabel|escape}</strong>
          {/if}
        </td>
      </tr>
      <tr><td class="label">{$form.title.label}</td><td>{$form.title.html}</td></tr>
      <tr><td class="label">{$form.header_text.label}</td><td>{$form.header_text.html}</td></tr>
      <tr><td class="label">{$form.footer_text.label}</td><td>{$form.footer_text.html}</td></tr>
      <tr>
        <td class="label">{ts domain="searchkit_pdf"}Show{/ts}</td>
        <td>
          {$form.show_date.html} {$form.show_date.label}<br>
          {$form.show_row_count.html} {$form.show_row_count.label}<br>
          {$form.show_page_numbers.html} {$form.show_page_numbers.label}<br>
          {$form.stripe_rows.html} {$form.stripe_rows.label}
        </td>
      </tr>
    </table>

    <h3>{ts domain="searchkit_pdf"}Page{/ts}</h3>
    <table class="form-layout-compressed">
      <tr><td class="label">{$form.paper_size.label}</td><td>{$form.paper_size.html}</td></tr>
      <tr><td class="label">{$form.orientation.label}</td><td>{$form.orientation.html}</td></tr>
      <tr><td class="label">{$form.font_size.label}</td><td>{$form.font_size.html}</td></tr>
      <tr><td class="label">{$form.margin.label}</td><td>{$form.margin.html}</td></tr>
    </table>

    {if $displayChosen}
      <h3>{ts domain="searchkit_pdf"}Columns{/ts}</h3>
      {if $columns}
        <p class="description">
          {ts domain="searchkit_pdf"}Widths are a percentage of the printable page width. Leave a width blank to share the remaining space equally. Columns are listed in the display's order; change the order in SearchKit.{/ts}
        </p>
        <table class="searchkit-pdf-columns display">
          <thead>
            <tr>
              <th>{ts domain="searchkit_pdf"}Include{/ts}</th>
              <th>{ts domain="searchkit_pdf"}Column{/ts}</th>
              <th>{ts domain="searchkit_pdf"}Width %{/ts}</th>
              <th>{ts domain="searchkit_pdf"}Alignment{/ts}</th>
            </tr>
          </thead>
          <tbody>
            {foreach from=$columns key=index item=column}
              <tr data-index="{$index}">
                <td class="searchkit-pdf-include">{$form.col_include.$index.html}</td>
                <td><strong>{$column.label|escape}</strong>{if $column.label != $column.key}<br><code class="description">{$column.key|escape}</code>{/if}</td>
                <td class="nowrap">{$form.col_width.$index.html} <span class="searchkit-pdf-effective description"></span></td>
                <td>{$form.col_align.$index.html}</td>
              </tr>
            {/foreach}
          </tbody>
          <tfoot>
            <tr>
              <td></td>
              <td class="right"><strong>{ts domain="searchkit_pdf"}Total set{/ts}</strong></td>
              <td><strong class="searchkit-pdf-total">0%</strong></td>
              <td></td>
            </tr>
          </tfoot>
        </table>
        <div class="searchkit-pdf-preview" aria-hidden="true">
          <div class="searchkit-pdf-preview-label description">{ts domain="searchkit_pdf"}Preview of column widths on the page:{/ts}</div>
          <div class="searchkit-pdf-preview-bar"></div>
        </div>
      {else}
        <div class="messages warning no-popup">{icon icon="fa-exclamation-triangle"}{/icon} {ts domain="searchkit_pdf"}This display has no printable columns.{/ts}</div>
      {/if}
    {else}
      <div class="messages status no-popup">{icon icon="fa-info-circle"}{/icon} {ts domain="searchkit_pdf"}Choose a search display, then click Continue to set the column widths.{/ts}</div>
    {/if}
  {/if}
  <div class="crm-submit-buttons">{include file="CRM/common/formButtons.tpl" location="bottom"}</div>
</div>
