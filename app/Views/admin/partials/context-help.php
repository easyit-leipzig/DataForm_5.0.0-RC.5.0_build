<?php
use EasyDidak\Services\DocumentationHelp;

$helpService = new DocumentationHelp(dirname(__DIR__, 4));
$helpItems = is_array($helpItems ?? null) ? $helpItems : [];
$helpId = 'context-help-' . substr(hash('sha256', (string)($_SERVER['REQUEST_URI'] ?? 'admin-help')), 0, 10);
?>
<style id="easydidak-context-help-v7">
@media (min-width:901px){
  .page-with-help{display:block!important}.page-with-help__content{min-width:0;margin-right:390px!important}
  .context-help{display:flex!important;flex-direction:column;position:fixed!important;z-index:1000!important;top:18px!important;right:18px!important;width:350px!important;max-height:calc(100vh - 36px)!important;box-sizing:border-box!important;background:#f7f9fb!important;border:2px solid #1f5c99!important;border-radius:10px!important;box-shadow:0 8px 28px rgba(31,43,55,.22)!important;overflow:hidden!important}
  .context-help.is-collapsed{width:58px!important;height:58px!important;min-height:58px!important}.context-help.is-collapsed .context-help__title h2,.context-help.is-collapsed .context-help__title p,.context-help.is-collapsed .context-help__search,.context-help.is-collapsed .context-help__export,.context-help.is-collapsed .context-help__nav,.context-help.is-collapsed .context-help__body{display:none!important}.context-help.is-collapsed .context-help__title{height:100%;padding:8px!important;justify-content:center;border:0!important}.context-help.is-collapsed .context-help__toggle{font-size:0}.context-help.is-collapsed .context-help__toggle::after{content:'?';font-size:24px;font-weight:700}
}
@media (max-width:900px){
  .page-with-help{display:block!important}.page-with-help__content{margin-right:0!important}.context-help{display:flex!important;flex-direction:column;position:static!important;width:auto!important;max-height:none!important;margin-top:24px!important;background:#f7f9fb!important;border:2px solid #1f5c99!important;border-radius:10px!important;overflow:hidden!important}
}
.context-help__title{display:flex;align-items:flex-start;gap:10px;background:#e9eef4;border-bottom:1px solid #cfd6df;padding:14px 16px}.context-help__title-text{min-width:0;flex:1}.context-help__title h2{margin:0;font-size:1.2rem}.context-help__title p{margin:5px 0 0;color:#55606d;font-size:.88rem}.context-help__toggle{flex:0 0 auto;margin:0!important;padding:6px 9px!important;border:1px solid #1f5c99;border-radius:5px;background:#fff;color:#1f5c99;cursor:pointer}
.context-help__search{display:grid;grid-template-columns:minmax(0,1fr) auto auto;gap:6px;padding:10px 12px;border-bottom:1px solid #d9dee5;background:#fff}.context-help__search input{min-width:0;margin:0!important;padding:8px 9px!important;border:1px solid #aeb9c6;border-radius:5px}.context-help__search button{margin:0!important;padding:7px 9px!important;border:1px solid #1f5c99;border-radius:5px;background:#fff;color:#1f5c99;cursor:pointer}.context-help__search button:disabled{opacity:.45;cursor:default}.context-help__search-status{grid-column:1/-1;margin:0;color:#55606d;font-size:.8rem}.context-help__nav{display:flex;gap:6px;overflow-x:auto;padding:9px 12px;border-bottom:1px solid #d9dee5;background:#fff}.context-help__nav button{flex:0 0 auto;margin:0!important;padding:6px 9px!important;border:1px solid #b9c3cf;border-radius:999px;background:#fff;cursor:pointer}.context-help__nav button[aria-selected="true"]{background:#1f5c99;color:#fff;border-color:#1f5c99}
.context-help__body{overflow-y:auto;overscroll-behavior:contain;padding:16px}.context-help__item{display:none}.context-help__item.is-active{display:block}.context-help__item h3{margin:0 0 9px}.context-help__item p{line-height:1.5}.context-help__all .context-help__item{display:block}.context-help__all .context-help__item+.context-help__item{border-top:1px solid #d9dee5;margin-top:16px;padding-top:16px}.help-source{font-size:.8rem;color:#55606d;border-top:1px solid #d9dee5;padding-top:9px}.help-source code{overflow-wrap:anywhere}
.help-topic-trigger{display:inline-flex;align-items:center;justify-content:center;width:22px;height:22px;margin-left:7px;padding:0!important;border:1px solid #1f5c99!important;border-radius:50%!important;background:#fff!important;color:#1f5c99!important;font-size:.78rem!important;font-weight:700!important;line-height:1!important;vertical-align:middle;cursor:pointer;box-shadow:none!important;text-decoration:none!important}
.help-topic-trigger:hover,.help-topic-trigger:focus{background:#1f5c99!important;color:#fff!important;outline:2px solid rgba(31,92,153,.25);outline-offset:2px}
.help-topic-highlight{outline:3px solid rgba(31,92,153,.42)!important;outline-offset:4px!important;border-radius:4px}
.context-help__item.is-context-selected{animation:helpTopicPulse .7s ease-out}.context-help mark{background:#ffe58a;padding:0 1px;border-radius:2px}.context-help mark.is-current{outline:2px solid #b35b00;background:#ffd064}.context-help__item.is-search-match{display:block}
@keyframes helpTopicPulse{0%{background:#dcecff}100%{background:transparent}}
.context-help__resize-handle{position:absolute;left:-7px;top:70px;bottom:18px;width:14px;cursor:ew-resize;z-index:2}.context-help__resize-handle::before{content:"";position:absolute;left:6px;top:0;bottom:0;width:2px;border-radius:2px;background:rgba(31,92,153,.28)}.context-help__resize-handle:hover::before,.context-help.is-resizing .context-help__resize-handle::before{background:#1f5c99}
.context-help__tools{display:flex;align-items:center;gap:6px;padding:8px 12px;border-bottom:1px solid #d9dee5;background:#f7f9fb}.context-help__tools span{font-size:.8rem;color:#55606d;margin-right:auto}.context-help__tools button{margin:0!important;padding:5px 9px!important;border:1px solid #1f5c99;border-radius:5px;background:#fff;color:#1f5c99;cursor:pointer}.context-help__tools button:hover,.context-help__tools button:focus{background:#1f5c99;color:#fff}.context-help__body{font-size:var(--help-font-size,16px)}
@media (max-width:900px){.context-help__resize-handle{display:none}.context-help__tools{position:sticky;top:0;z-index:1}}

.context-help__memory{border-bottom:1px solid #d9dee5;background:#fff}.context-help__memory-tabs{display:flex;gap:6px;padding:8px 12px 0}.context-help__memory-tabs button{margin:0!important;padding:6px 9px!important;border:1px solid #b9c3cf;border-radius:6px 6px 0 0;background:#f7f9fb;cursor:pointer}.context-help__memory-tabs button[aria-selected="true"]{background:#1f5c99;color:#fff;border-color:#1f5c99}.context-help__memory-panel{display:none;padding:9px 12px 11px;max-height:150px;overflow:auto}.context-help__memory-panel.is-active{display:block}.context-help__memory-list{list-style:none;margin:0;padding:0}.context-help__memory-list li{display:flex;gap:6px;align-items:flex-start;padding:5px 0;border-bottom:1px solid #edf0f3}.context-help__memory-list li:last-child{border-bottom:0}.context-help__memory-open{flex:1;margin:0!important;padding:3px 0!important;border:0!important;background:transparent!important;color:#1f5c99!important;text-align:left;cursor:pointer}.context-help__memory-remove{margin:0!important;padding:2px 6px!important;border:1px solid #b9c3cf;border-radius:4px;background:#fff;cursor:pointer}.context-help__memory-empty{margin:0;color:#667085;font-size:.84rem}.context-help__favorite{float:right;margin:0 0 6px 8px!important;padding:3px 7px!important;border:1px solid #b9c3cf;border-radius:5px;background:#fff;color:#1f5c99;cursor:pointer}.context-help__favorite[aria-pressed="true"]{background:#fff3bf;border-color:#c58b00;color:#7a5200}
.context-help__export{display:grid;grid-template-columns:minmax(0,1fr) repeat(3,auto);gap:6px;align-items:center;padding:9px 12px;border-bottom:1px solid #d9dee5;background:#fff}.context-help__export select,.context-help__export button{margin:0!important;padding:7px 8px!important;border:1px solid #1f5c99;border-radius:5px;background:#fff;color:#1f5c99}.context-help__export button{cursor:pointer}.context-help__export button:hover,.context-help__export button:focus{background:#1f5c99;color:#fff}.context-help__export-status{grid-column:1/-1;margin:0;color:#55606d;font-size:.8rem;min-height:1.1em}@media(max-width:430px){.context-help__export{grid-template-columns:1fr 1fr}.context-help__export select{grid-column:1/-1}}
.context-help__version-summary{display:flex;align-items:center;gap:8px;padding:8px 12px;border-bottom:1px solid #d9dee5;background:#fff;font-size:.82rem}.context-help__version-summary strong{margin-right:auto}.context-help__version-summary button{margin:0!important;padding:5px 8px!important;border:1px solid #1f5c99;border-radius:5px;background:#fff;color:#1f5c99;cursor:pointer}.help-version{display:flex;flex-wrap:wrap;gap:6px;align-items:center;margin-top:10px;padding-top:9px;border-top:1px solid #d9dee5;font-size:.78rem;color:#55606d}.help-version__badge{display:inline-flex;padding:2px 7px;border-radius:999px;font-weight:700}.help-version__badge--current{background:#dff4e7;color:#176b3a}.help-version__badge--review{background:#fff1c2;color:#7a5700}.help-version__badge--outdated,.help-version__badge--missing{background:#fde2e2;color:#9b1c1c}.help-version__changed{display:none;padding:2px 7px;border-radius:999px;background:#dcecff;color:#174f86;font-weight:700}.context-help__item.is-help-changed .help-version__changed{display:inline-flex}
@media print{.context-help,.help-topic-trigger{display:none!important}.page-with-help__content{margin-right:0!important}}
</style>
<aside id="<?= htmlspecialchars($helpId, ENT_QUOTES, 'UTF-8') ?>" class="context-help" aria-label="Kontextbezogene Hilfe" data-help-frame>
    <div class="context-help__resize-handle" data-help-resize-handle role="separator" aria-orientation="vertical" aria-label="Breite des Hilferahmens ändern" title="Ziehen, um die Breite zu ändern"></div>
    <header class="context-help__title">
        <div class="context-help__title-text">
            <h2>Hilfe zu dieser Seite</h2>
            <p>Wähle den passenden Themenbereich. Der Rahmen bleibt sichtbar.</p>
        </div>
        <button class="context-help__toggle" type="button" aria-expanded="true" title="Hilferahmen ein- oder ausklappen">Einklappen</button>
    </header>
    <div class="context-help__tools" aria-label="Darstellung der Hilfe">
        <span>Darstellung</span>
        <button type="button" data-help-font-decrease aria-label="Hilfetext verkleinern" title="Hilfetext verkleinern">A−</button>
        <button type="button" data-help-font-reset aria-label="Normale Textgröße wiederherstellen" title="Normale Textgröße">A</button>
        <button type="button" data-help-font-increase aria-label="Hilfetext vergrößern" title="Hilfetext vergrößern">A+</button>
        <button type="button" data-help-width-reset aria-label="Standardbreite wiederherstellen" title="Standardbreite">↔</button>
    </div>
    <section class="context-help__export" aria-label="Hilfe drucken oder exportieren">
        <select data-help-export-scope aria-label="Umfang der Ausgabe">
            <option value="current">Aktuelles Hilfethema</option>
            <option value="all">Alle Hilfethemen der Seite</option>
        </select>
        <button type="button" data-help-print title="Hilfe drucken">Drucken</button>
        <button type="button" data-help-copy title="Hilfe als Text kopieren">Kopieren</button>
        <button type="button" data-help-download title="Hilfe als HTML-Datei speichern">HTML</button>
        <p class="context-help__export-status" data-help-export-status aria-live="polite"></p>
    </section>
    <div class="context-help__version-summary" aria-label="Dokumentationsstand">
        <strong>Dokumentationsstand</strong>
        <span data-help-version-status>Wird geprüft …</span>
        <button type="button" data-help-mark-read title="Aktuelle Dokumentationsstände als gelesen markieren">Als gelesen markieren</button>
    </div>
    <section class="context-help__memory" aria-label="Gespeicherte Hilfethemen">
        <div class="context-help__memory-tabs" role="tablist">
            <button type="button" role="tab" data-help-memory-tab="favorites" aria-selected="true">★ Favoriten</button>
            <button type="button" role="tab" data-help-memory-tab="history" aria-selected="false">Verlauf</button>
        </div>
        <div class="context-help__memory-panel is-active" data-help-memory-panel="favorites"><ul class="context-help__memory-list" data-help-favorites></ul></div>
        <div class="context-help__memory-panel" data-help-memory-panel="history"><ul class="context-help__memory-list" data-help-history></ul></div>
    </section>
    <div class="context-help__search" role="search" aria-label="Dokumentationshilfe durchsuchen">
        <input type="search" data-help-search placeholder="Hilfe durchsuchen …" autocomplete="off" aria-label="Hilfetexte durchsuchen">
        <button type="button" data-help-prev title="Vorheriger Treffer" disabled>↑</button>
        <button type="button" data-help-next title="Nächster Treffer" disabled>↓</button>
        <p class="context-help__search-status" data-help-search-status aria-live="polite">Suchbegriff eingeben.</p>
    </div>
    <?php if (count($helpItems) > 1): ?>
    <nav class="context-help__nav" aria-label="Hilfethemen">
        <button type="button" data-help-target="all" aria-selected="true">Alle</button>
        <?php foreach ($helpItems as $index => $helpItem): ?>
            <button type="button" data-help-target="item-<?= (int)$index ?>" aria-selected="false"><?= htmlspecialchars((string)$helpItem['title'], ENT_QUOTES, 'UTF-8') ?></button>
        <?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <div class="context-help__body context-help__all">
        <?php if ($helpItems === []): ?>
            <section class="context-help__item is-active"><p>Für diese Seite sind noch keine Dokumentationsabschnitte zugeordnet.</p></section>
        <?php endif; ?>
        <?php foreach ($helpItems as $index => $helpItem): ?>
            <?php
            if (isset($helpItem['text'], $helpItem['source'])) {
                $meta = $helpService->metadata((string)$helpItem['source']);
                $entry = array_merge(['text' => (string)$helpItem['text'], 'source' => (string)$helpItem['source']], $meta);
            } else {
                $entry = $helpService->excerpt((string)$helpItem['file'], (string)$helpItem['heading'], (string)$helpItem['title'], (string)$helpItem['fallback']);
            }
            ?>
            <section class="context-help__item is-active" data-help-item="item-<?= (int)$index ?>" data-help-title="<?= htmlspecialchars((string)$helpItem['title'], ENT_QUOTES, 'UTF-8') ?>" data-help-checksum="<?= htmlspecialchars((string)($entry['checksum'] ?? 'unknown'), ENT_QUOTES, 'UTF-8') ?>">
                <button type="button" class="context-help__favorite" data-help-favorite aria-pressed="false" title="Hilfethema als Favorit speichern">☆</button>
                <h3><?= htmlspecialchars((string)$helpItem['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p><?= htmlspecialchars($entry['text'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="help-source">Quelle: <code><?= htmlspecialchars($entry['source'], ENT_QUOTES, 'UTF-8') ?></code></p>
                <?php $status = (string)($entry['status'] ?? 'missing'); ?>
                <div class="help-version">
                    <span class="help-version__badge help-version__badge--<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars(['current' => 'aktuell', 'review' => 'prüfen', 'outdated' => 'veraltet', 'missing' => 'Quelle fehlt'][$status] ?? 'unbekannt', ENT_QUOTES, 'UTF-8') ?></span>
                    <span>Version <?= htmlspecialchars((string)($entry['version'] ?? 'unbekannt'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span>geändert <?= htmlspecialchars((string)($entry['modified'] ?? 'unbekannt'), ENT_QUOTES, 'UTF-8') ?></span>
                    <span class="help-version__changed">seit letztem Lesen geändert</span>
                </div>
            </section>
        <?php endforeach; ?>
    </div>
</aside>
<script>
(function(){
  const frame=document.getElementById(<?= json_encode($helpId) ?>); if(!frame)return;
  const toggle=frame.querySelector('.context-help__toggle');
  const storageKey='easyDidakHelpCollapsed';
  const body=frame.querySelector('.context-help__body');
  const items=[...frame.querySelectorAll('[data-help-item]')];
  const navButtons=[...frame.querySelectorAll('[data-help-target]')];
  const searchInput=frame.querySelector('[data-help-search]');
  const searchStatus=frame.querySelector('[data-help-search-status]');
  const prevButton=frame.querySelector('[data-help-prev]');
  const nextButton=frame.querySelector('[data-help-next]');
  const resizeHandle=frame.querySelector('[data-help-resize-handle]');
  const fontDecrease=frame.querySelector('[data-help-font-decrease]');
  const fontReset=frame.querySelector('[data-help-font-reset]');
  const fontIncrease=frame.querySelector('[data-help-font-increase]');
  const widthReset=frame.querySelector('[data-help-width-reset]');
  const exportScope=frame.querySelector('[data-help-export-scope]');
  const printButton=frame.querySelector('[data-help-print]');
  const copyButton=frame.querySelector('[data-help-copy]');
  const downloadButton=frame.querySelector('[data-help-download]');
  const exportStatus=frame.querySelector('[data-help-export-status]');
  const memoryTabs=[...frame.querySelectorAll('[data-help-memory-tab]')];
  const memoryPanels=[...frame.querySelectorAll('[data-help-memory-panel]')];
  const favoritesList=frame.querySelector('[data-help-favorites]');
  const historyList=frame.querySelector('[data-help-history]');
  const versionStatus=frame.querySelector('[data-help-version-status]');
  const markReadButton=frame.querySelector('[data-help-mark-read]');
  const favoritesStorageKey='easyDidakHelpFavoritesV1';
  const historyStorageKey='easyDidakHelpHistoryV1';
  const versionsStorageKey='easyDidakHelpVersionsV1';
  const currentPath=window.location.pathname;
  const widthStorageKey='easyDidakHelpWidth';
  const fontStorageKey='easyDidakHelpFontSize';
  const defaultWidth=350;
  const minWidth=300;
  const maxWidth=640;
  const defaultFontSize=16;
  const minFontSize=13;
  const maxFontSize=22;
  let searchMarks=[];
  let currentMark=-1;

  const applyCollapsed=(collapsed)=>{
    frame.classList.toggle('is-collapsed',collapsed);
    toggle.setAttribute('aria-expanded',String(!collapsed));
    toggle.textContent=collapsed?'Öffnen':'Einklappen';
  };
  try{applyCollapsed(localStorage.getItem(storageKey)==='1')}catch(e){applyCollapsed(false)}
  toggle.addEventListener('click',()=>{
    const collapsed=!frame.classList.contains('is-collapsed');
    applyCollapsed(collapsed);
    try{localStorage.setItem(storageKey,collapsed?'1':'0')}catch(e){}
  });

  const clamp=(value,min,max)=>Math.min(max,Math.max(min,value));
  const applyWidth=(width,persist=true)=>{
    const safe=clamp(Number(width)||defaultWidth,minWidth,maxWidth);
    if(window.matchMedia('(min-width:901px)').matches){
      frame.style.setProperty('width',safe+'px','important');
      const pageContent=document.querySelector('.page-with-help__content');
      if(pageContent)pageContent.style.setProperty('margin-right',(safe+40)+'px','important');
    }
    if(persist){try{localStorage.setItem(widthStorageKey,String(safe))}catch(e){}}
  };
  const applyFontSize=(size,persist=true)=>{
    const safe=clamp(Number(size)||defaultFontSize,minFontSize,maxFontSize);
    frame.style.setProperty('--help-font-size',safe+'px');
    if(persist){try{localStorage.setItem(fontStorageKey,String(safe))}catch(e){}}
  };
  try{applyWidth(localStorage.getItem(widthStorageKey)||defaultWidth,false)}catch(e){applyWidth(defaultWidth,false)}
  try{applyFontSize(localStorage.getItem(fontStorageKey)||defaultFontSize,false)}catch(e){applyFontSize(defaultFontSize,false)}
  if(resizeHandle){
    resizeHandle.addEventListener('pointerdown',(event)=>{
      if(!window.matchMedia('(min-width:901px)').matches)return;
      event.preventDefault();
      frame.classList.add('is-resizing');
      resizeHandle.setPointerCapture(event.pointerId);
      const startX=event.clientX;
      const startWidth=frame.getBoundingClientRect().width;
      const move=(moveEvent)=>applyWidth(startWidth+(startX-moveEvent.clientX),false);
      const end=(endEvent)=>{
        resizeHandle.removeEventListener('pointermove',move);
        resizeHandle.removeEventListener('pointerup',end);
        resizeHandle.removeEventListener('pointercancel',end);
        frame.classList.remove('is-resizing');
        try{localStorage.setItem(widthStorageKey,String(Math.round(frame.getBoundingClientRect().width)))}catch(e){}
        try{resizeHandle.releasePointerCapture(endEvent.pointerId)}catch(e){}
      };
      resizeHandle.addEventListener('pointermove',move);
      resizeHandle.addEventListener('pointerup',end);
      resizeHandle.addEventListener('pointercancel',end);
    });
  }
  if(fontDecrease)fontDecrease.addEventListener('click',()=>applyFontSize(parseFloat(getComputedStyle(frame).getPropertyValue('--help-font-size'))-1));
  if(fontIncrease)fontIncrease.addEventListener('click',()=>applyFontSize(parseFloat(getComputedStyle(frame).getPropertyValue('--help-font-size'))+1));
  if(fontReset)fontReset.addEventListener('click',()=>applyFontSize(defaultFontSize));
  if(widthReset)widthReset.addEventListener('click',()=>applyWidth(defaultWidth));
  window.addEventListener('resize',()=>{try{applyWidth(localStorage.getItem(widthStorageKey)||defaultWidth,false)}catch(e){}});

  const readStored=(key)=>{try{const value=JSON.parse(localStorage.getItem(key)||'[]');return Array.isArray(value)?value:[]}catch(e){return []}};
  const writeStored=(key,value)=>{try{localStorage.setItem(key,JSON.stringify(value))}catch(e){}};
  const versionKey=(item)=>currentPath+'#'+(item.dataset.helpItem||'');
  const refreshVersions=()=>{
    const stored=readStored(versionsStorageKey);
    const map=Object.fromEntries(stored.map(entry=>[entry.key,entry.checksum]));
    let changed=0;
    items.forEach(item=>{const checksum=item.dataset.helpChecksum||'unknown';const old=map[versionKey(item)];const isChanged=Boolean(old&&old!==checksum);item.classList.toggle('is-help-changed',isChanged);if(isChanged)changed++;});
    if(versionStatus)versionStatus.textContent=changed>0?(changed+' Änderung'+(changed===1?'':'en')+' seit dem letzten Lesen'):'Alle Hilfetexte auf bekanntem Stand';
  };
  const markVersionsRead=()=>{
    let stored=readStored(versionsStorageKey);const map=new Map(stored.map(entry=>[entry.key,entry]));
    items.forEach(item=>map.set(versionKey(item),{key:versionKey(item),checksum:item.dataset.helpChecksum||'unknown',readAt:new Date().toISOString()}));
    writeStored(versionsStorageKey,[...map.values()].slice(-500));refreshVersions();
  };
  if(markReadButton)markReadButton.addEventListener('click',markVersionsRead);
  refreshVersions();
  const topicRecord=(item)=>({path:currentPath,target:item.dataset.helpItem||'',title:item.dataset.helpTitle||item.querySelector('h3')?.textContent||'Hilfethema'});
  const sameRecord=(a,b)=>a.path===b.path&&a.target===b.target;
  const openRecord=(record)=>{
    if(record.path===currentPath){selectTopic(record.target,true);return;}
    const url=new URL(record.path,window.location.origin);url.searchParams.set('help_topic',record.target);window.location.href=url.toString();
  };
  const renderMemoryList=(list,records,removable)=>{
    if(!list)return;list.textContent='';
    if(records.length===0){const p=document.createElement('p');p.className='context-help__memory-empty';p.textContent=removable?'Noch keine Favoriten gespeichert.':'Noch kein Hilfethema aufgerufen.';list.appendChild(p);return;}
    records.forEach(record=>{
      const li=document.createElement('li');const open=document.createElement('button');open.type='button';open.className='context-help__memory-open';open.textContent=record.title;open.title=record.path;open.addEventListener('click',()=>openRecord(record));li.appendChild(open);
      if(removable){const remove=document.createElement('button');remove.type='button';remove.className='context-help__memory-remove';remove.textContent='×';remove.title='Favorit entfernen';remove.addEventListener('click',()=>{const next=readStored(favoritesStorageKey).filter(entry=>!sameRecord(entry,record));writeStored(favoritesStorageKey,next);refreshMemory();});li.appendChild(remove)}
      list.appendChild(li);
    });
  };
  const refreshFavoriteButtons=()=>{const favorites=readStored(favoritesStorageKey);items.forEach(item=>{const button=item.querySelector('[data-help-favorite]');if(!button)return;const active=favorites.some(entry=>sameRecord(entry,topicRecord(item)));button.setAttribute('aria-pressed',String(active));button.textContent=active?'★':'☆';button.title=active?'Favorit entfernen':'Hilfethema als Favorit speichern';});};
  const refreshMemory=()=>{renderMemoryList(favoritesList,readStored(favoritesStorageKey),true);renderMemoryList(historyList,readStored(historyStorageKey),false);refreshFavoriteButtons();};
  const addHistory=(item)=>{if(!item)return;const record=topicRecord(item);let history=readStored(historyStorageKey).filter(entry=>!sameRecord(entry,record));history.unshift(record);writeStored(historyStorageKey,history.slice(0,12));refreshMemory();};
  items.forEach(item=>item.querySelector('[data-help-favorite]')?.addEventListener('click',()=>{const record=topicRecord(item);let favorites=readStored(favoritesStorageKey);const exists=favorites.some(entry=>sameRecord(entry,record));favorites=exists?favorites.filter(entry=>!sameRecord(entry,record)):[record,...favorites].slice(0,30);writeStored(favoritesStorageKey,favorites);refreshMemory();}));
  memoryTabs.forEach(tab=>tab.addEventListener('click',()=>{const target=tab.dataset.helpMemoryTab;memoryTabs.forEach(button=>button.setAttribute('aria-selected',String(button===tab)));memoryPanels.forEach(panel=>panel.classList.toggle('is-active',panel.dataset.helpMemoryPanel===target));}));
  refreshMemory();

  const clearSearchHighlights=()=>{
    frame.querySelectorAll('mark[data-help-mark]').forEach(mark=>mark.replaceWith(document.createTextNode(mark.textContent||'')));
    items.forEach(item=>item.classList.remove('is-search-match'));
    searchMarks=[];currentMark=-1;
    if(prevButton)prevButton.disabled=true;if(nextButton)nextButton.disabled=true;
  };
  const resetSearch=()=>{if(searchInput)searchInput.value='';clearSearchHighlights();if(searchStatus)searchStatus.textContent='Suchbegriff eingeben.';};

  const selectTopic=(target,focusFrame=false)=>{
    resetSearch();
    applyCollapsed(false);
    try{localStorage.setItem(storageKey,'0')}catch(e){}
    navButtons.forEach(b=>b.setAttribute('aria-selected',String(b.dataset.helpTarget===target)));
    body.classList.toggle('context-help__all',target==='all');
    items.forEach(item=>{
      const active=target==='all'||item.dataset.helpItem===target;
      item.classList.toggle('is-active',active);
      item.classList.remove('is-context-selected');
      if(active&&target!=='all') requestAnimationFrame(()=>item.classList.add('is-context-selected'));
    });
    body.scrollTop=0;
    if(target!=='all'){const activeItem=items.find(item=>item.dataset.helpItem===target);addHistory(activeItem);}
    if(focusFrame){frame.scrollIntoView({block:'nearest',behavior:'smooth'});}
  };

  navButtons.forEach(button=>button.addEventListener('click',()=>selectTopic(button.dataset.helpTarget||'all')));
  const requestedTopic=new URLSearchParams(window.location.search).get('help_topic');
  if(requestedTopic&&items.some(item=>item.dataset.helpItem===requestedTopic)){selectTopic(requestedTopic,true);}

  const escapeRegExp=(value)=>String(value).replace(/[.*+?^${}()|[\]\\]/g,'\\$&');
  const highlightIn=(root,query)=>{
    const walker=document.createTreeWalker(root,NodeFilter.SHOW_TEXT,{acceptNode(node){
      if(!node.nodeValue||!node.nodeValue.toLocaleLowerCase('de-DE').includes(query.toLocaleLowerCase('de-DE')))return NodeFilter.FILTER_REJECT;
      if(node.parentElement&&node.parentElement.closest('.help-source,mark'))return NodeFilter.FILTER_REJECT;
      return NodeFilter.FILTER_ACCEPT;
    }});
    const nodes=[];while(walker.nextNode())nodes.push(walker.currentNode);
    const regex=new RegExp('('+escapeRegExp(query)+')','giu');
    nodes.forEach(node=>{
      const parts=node.nodeValue.split(regex);if(parts.length<2)return;
      const fragment=document.createDocumentFragment();
      parts.forEach(part=>{
        if(part.toLocaleLowerCase('de-DE')===query.toLocaleLowerCase('de-DE')){
          const mark=document.createElement('mark');mark.dataset.helpMark='1';mark.textContent=part;fragment.appendChild(mark);
        }else fragment.appendChild(document.createTextNode(part));
      });
      node.replaceWith(fragment);
    });
  };
  const focusMark=(index)=>{
    if(searchMarks.length===0)return;
    currentMark=(index+searchMarks.length)%searchMarks.length;
    searchMarks.forEach((mark,i)=>mark.classList.toggle('is-current',i===currentMark));
    searchMarks[currentMark].scrollIntoView({block:'center',behavior:'smooth'});
    if(searchStatus)searchStatus.textContent=(currentMark+1)+' von '+searchMarks.length+' Treffern';
  };
  const runSearch=()=>{
    clearSearchHighlights();
    const query=(searchInput?.value||'').trim();
    if(query.length<2){
      body.classList.add('context-help__all');items.forEach(item=>item.classList.add('is-active'));
      navButtons.forEach(b=>b.setAttribute('aria-selected',String(b.dataset.helpTarget==='all')));
      if(searchStatus)searchStatus.textContent=query.length===1?'Mindestens zwei Zeichen eingeben.':'Suchbegriff eingeben.';
      return;
    }
    applyCollapsed(false);body.classList.remove('context-help__all');navButtons.forEach(b=>b.setAttribute('aria-selected','false'));
    items.forEach(item=>{
      const match=item.textContent.toLocaleLowerCase('de-DE').includes(query.toLocaleLowerCase('de-DE'));
      item.classList.toggle('is-active',match);item.classList.toggle('is-search-match',match);
      if(match)highlightIn(item,query);
    });
    searchMarks=[...frame.querySelectorAll('mark[data-help-mark]')];
    if(prevButton)prevButton.disabled=searchMarks.length===0;if(nextButton)nextButton.disabled=searchMarks.length===0;
    if(searchMarks.length){focusMark(0);}else if(searchStatus)searchStatus.textContent='Keine Treffer für „'+query+'“.';
  };
  searchInput?.addEventListener('input',runSearch);
  searchInput?.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();focusMark(currentMark+(event.shiftKey?-1:1));}if(event.key==='Escape'){resetSearch();selectTopic('all');}});
  prevButton?.addEventListener('click',()=>focusMark(currentMark-1));
  nextButton?.addEventListener('click',()=>focusMark(currentMark+1));

  const exportItems=()=>{
    if(exportScope?.value==='all')return items;
    const selected=navButtons.find(button=>button.getAttribute('aria-selected')==='true')?.dataset.helpTarget;
    if(selected&&selected!=='all')return items.filter(item=>item.dataset.helpItem===selected);
    return items.filter(item=>item.classList.contains('is-active')).slice(0,1).length?items.filter(item=>item.classList.contains('is-active')).slice(0,1):items.slice(0,1);
  };
  const exportTitle=()=>{
    const pageTitle=(document.querySelector('.page-with-help__content h1')?.textContent||document.title||'easyDidak').replace(/\?/g,'').trim();
    return 'easyDidak – Hilfe: '+pageTitle;
  };
  const exportHtml=()=>{
    const sections=exportItems().map(item=>{
      const clone=item.cloneNode(true);
      clone.querySelectorAll('button,mark').forEach(node=>{if(node.tagName==='MARK')node.replaceWith(document.createTextNode(node.textContent||''));else node.remove();});
      return '<section>'+clone.innerHTML+'</section>';
    }).join('\n');
    return '<!doctype html><html lang="de"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'+exportTitle().replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[c]))+'</title><style>body{font-family:Arial,sans-serif;max-width:900px;margin:40px auto;padding:0 24px;color:#1f2b37}h1{border-bottom:2px solid #1f5c99;padding-bottom:12px}section{margin:24px 0;padding-bottom:18px;border-bottom:1px solid #d9dee5}.help-source{font-size:.85rem;color:#55606d}code{overflow-wrap:anywhere}@media print{body{margin:0;max-width:none}}</style></head><body><h1>'+exportTitle()+'</h1>'+sections+'<p><small>Erzeugt am '+new Date().toLocaleString('de-DE')+'</small></p></body></html>';
  };
  const exportText=()=>exportTitle()+'\n\n'+exportItems().map(item=>{
    const title=item.querySelector('h3')?.textContent?.trim()||'Hilfethema';
    const paragraphs=[...item.querySelectorAll('p')].map(p=>p.textContent.trim()).filter(Boolean);
    return title+'\n'+paragraphs.join('\n');
  }).join('\n\n--------------------\n\n');
  const setExportStatus=(message)=>{if(exportStatus){exportStatus.textContent=message;window.setTimeout(()=>{if(exportStatus.textContent===message)exportStatus.textContent='';},3500)}};
  printButton?.addEventListener('click',()=>{
    const printWindow=window.open('','_blank','noopener,noreferrer');
    if(!printWindow){setExportStatus('Druckfenster wurde vom Browser blockiert.');return;}
    printWindow.document.open();printWindow.document.write(exportHtml());printWindow.document.close();
    printWindow.addEventListener('load',()=>{printWindow.focus();printWindow.print();},{once:true});
  });
  copyButton?.addEventListener('click',async()=>{
    try{await navigator.clipboard.writeText(exportText());setExportStatus('Hilfetext wurde kopiert.');}
    catch(error){const area=document.createElement('textarea');area.value=exportText();document.body.appendChild(area);area.select();document.execCommand('copy');area.remove();setExportStatus('Hilfetext wurde kopiert.');}
  });
  downloadButton?.addEventListener('click',()=>{
    const blob=new Blob([exportHtml()],{type:'text/html;charset=utf-8'});const url=URL.createObjectURL(blob);const link=document.createElement('a');
    const slug=exportTitle().toLocaleLowerCase('de-DE').replace(/[^a-z0-9äöüß]+/g,'-').replace(/^-|-$/g,'').slice(0,80)||'easydidak-hilfe';
    link.href=url;link.download=slug+'.html';document.body.appendChild(link);link.click();link.remove();window.setTimeout(()=>URL.revokeObjectURL(url),1000);setExportStatus('HTML-Datei wurde erstellt.');
  });

  const normalize=(value)=>String(value||'').toLocaleLowerCase('de-DE').replace(/[^a-z0-9äöüß]+/g,' ').trim();
  const stop=new Set(['der','die','das','den','dem','des','und','oder','für','mit','von','zur','zum','zu','ein','eine','einer','eines','auf','in','im','an','aus','anzeigen','seite']);
  const words=(value)=>normalize(value).split(/\s+/).filter(w=>w.length>2&&!stop.has(w));
  const topicData=items.map((item,index)=>({
    target:item.dataset.helpItem||('item-'+index),
    text:normalize(item.textContent),
    words:new Set(words(item.querySelector('h3')?.textContent+' '+item.textContent))
  }));
  const bestTopic=(element)=>{
    const raw=[element.getAttribute('aria-label'),element.getAttribute('title'),element.textContent,element.getAttribute('name'),element.getAttribute('for')].filter(Boolean).join(' ');
    const elementWords=words(raw);
    let best=topicData[0]||null,bestScore=-1;
    topicData.forEach(topic=>{
      let score=0;
      elementWords.forEach(word=>{if(topic.words.has(word))score+=3;else if(topic.text.includes(word))score+=1;});
      if(score>bestScore){best=topic;bestScore=score;}
    });
    return best;
  };

  const content=document.querySelector('.page-with-help__content');
  if(!content||topicData.length===0)return;
  const selector='h1,h2,h3,label,th,.button,.table-actions a,input[type="submit"],button[type="submit"]';
  [...content.querySelectorAll(selector)].forEach((element,index)=>{
    if(element.closest('.context-help')||element.classList.contains('help-topic-trigger')||element.dataset.noHelpTrigger==='true')return;
    const topic=bestTopic(element); if(!topic)return;
    const trigger=document.createElement('button');
    trigger.type='button';
    trigger.className='help-topic-trigger';
    trigger.textContent='?';
    trigger.title='Hilfe zu „'+(element.textContent||element.getAttribute('aria-label')||'diesem Element').trim().replace(/\s+/g,' ').slice(0,80)+'“ anzeigen';
    trigger.setAttribute('aria-label',trigger.title);
    trigger.dataset.helpLinkedTarget=topic.target;
    trigger.addEventListener('click',(event)=>{
      event.preventDefault();event.stopPropagation();
      document.querySelectorAll('.help-topic-highlight').forEach(node=>node.classList.remove('help-topic-highlight'));
      element.classList.add('help-topic-highlight');
      window.setTimeout(()=>element.classList.remove('help-topic-highlight'),1800);
      selectTopic(topic.target,true);
    });
    if(element.matches('input,button,a')) element.insertAdjacentElement('afterend',trigger);
    else element.appendChild(trigger);
  });
})();
</script>
