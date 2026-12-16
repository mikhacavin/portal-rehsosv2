<style>
#pit-roles{--pr-ink:var(--ink);--pr-muted:var(--muted);--pr-border:var(--border);--pr-primary:var(--primary);--pr-dark:var(--primary-dark);--pr-soft:var(--surface-soft);--pr-green:var(--primary-soft);--pr-danger:var(--danger);color:var(--pr-ink);min-width:0;max-width:100%}
#pit-roles *,#pit-roles *::before,#pit-roles *::after{box-sizing:border-box}
#pit-roles .pr-head{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap;margin-bottom:24px}
#pit-roles .pr-title{font-size: clamp(24px, 3vw, 26px);font-weight: 650;line-height:1.2;letter-spacing: -.45px;margin:0 0 7px}
#pit-roles .pr-sub{font-size:14px;color:var(--pr-muted);margin:0}
#pit-roles .pr-btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:40px;padding:0 14px;color:var(--pr-muted);font:inherit;font-size:13px;font-weight:650;border:1px solid var(--pr-border);border-radius:8px;background:white;white-space:nowrap;text-decoration:none;cursor:pointer;width:auto;box-shadow:none}
#pit-roles .pr-btn:hover:not(:disabled){color:var(--pr-ink);background:var(--pr-soft);border-color:var(--border-strong)}
#pit-roles .pr-btn-primary{background:var(--pr-primary);border-color:var(--pr-primary);color:white}
#pit-roles .pr-btn-primary:hover:not(:disabled){background:var(--pr-dark);color:white}
#pit-roles .pr-btn-danger{background:#f8ecee;border-color:#e6c5ca;color:var(--danger)}
#pit-roles .pr-btn-small{min-height:29px;gap:5px;padding:4px 8px;font-size:12px;color:var(--pr-primary)}
#pit-roles .pr-btn:disabled{opacity:.5;cursor:not-allowed}
#pit-roles .pr-actions{display:flex;align-items:center;flex-wrap:wrap;gap:7px}
#pit-roles .pr-icon{width:17px;height:17px;display:inline-block;flex:none;vertical-align:middle;fill:none;stroke:currentColor;stroke-width:1.7;stroke-linecap:round;stroke-linejoin:round}
#pit-roles .pr-btn-small .pr-icon{width:14px;height:14px}
#pit-roles .pr-card{background:#fff;border:1px solid var(--pr-border);border-radius: var(--radius);box-shadow: var(--shadow);overflow:hidden;min-width:0}
#pit-roles .pr-filters{padding:20px;display:grid;grid-template-columns:minmax(170px,1.75fr) minmax(130px,1fr) minmax(130px,.9fr) auto;gap:12px;align-items:end;border-bottom:1px solid var(--pr-border)}
#pit-roles .pr-field{min-width:0}
#pit-roles .pr-label{display:block;font-size: 13px;font-weight:650;color:#52645a;margin-bottom:7px}
#pit-roles .pr-control{width:100%;min-width:0;height:40px;color:var(--pr-ink);font:inherit;font-size:13px;padding:0 12px;background:#fff;border:1px solid var(--border-strong);border-radius:8px;box-shadow:none}
#pit-roles .pr-control:focus,#pit-roles .pr-btn:focus-visible,#pit-roles input[type=checkbox]:focus-visible{outline:2px solid var(--focus);outline-offset:2px}
#pit-roles .pr-search{position:relative}
#pit-roles .pr-search .pr-control{padding-left:34px}
#pit-roles .pr-search .pr-icon{position:absolute;left:11px;top:12px;width:16px;height:16px;color:var(--pr-muted);pointer-events:none}
#pit-roles .pr-card-title{padding:18px 20px 15px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap}
#pit-roles .pr-card-title h2,#pit-roles .pr-matrix-title h2{font-size:16px;font-weight:700;letter-spacing:-.2px;margin:0}
#pit-roles .pr-count{font-size:12px;color:var(--pr-muted);font-weight:600}
#pit-roles .pr-scroll{overflow-x:auto;max-width:100%;overscroll-behavior-x:contain}
#pit-roles .pr-table{border-collapse:collapse;width:100%;text-align:left;margin:0}
#pit-roles .pr-table th{background:var(--pr-soft);color:#52645a;font-size: 12px;font-weight:700;letter-spacing:.22px;padding:11px 16px;border-top:1px solid var(--pr-border);white-space:nowrap;text-align:left}
#pit-roles .pr-table td{padding: 10px 16px;border-bottom:1px solid var(--pr-border);font-size:13px;vertical-align:middle;line-height:1.5}
#pit-roles .pr-table tr:last-child td{border-bottom:0}
#pit-roles .pr-list-table{min-width:795px}
#pit-roles .pr-list-table th:first-child,#pit-roles .pr-list-table td:first-child{padding-left:20px}
#pit-roles .pr-list-table tbody tr:hover td{background:#fbfcfa}
#pit-roles .pr-namecell,#pit-roles .pr-section-head{display:flex;align-items:center;gap:11px;min-width:0}
#pit-roles .pr-mark{display:grid;place-items:center;width:36px;height:36px;border-radius:10px;background:var(--pr-green);color:var(--pr-dark);flex:none}
#pit-roles .pr-mark-neutral{background:var(--pr-soft);color:var(--pr-muted)}
#pit-roles .pr-mark-blue{background:#e7f0f5;color:#365f77}
#pit-roles .pr-mark .pr-icon{width:19px;height:19px}
#pit-roles .pr-name{font-size:13px;font-weight:700;overflow-wrap:anywhere}
#pit-roles .pr-secondary{display:block;color:var(--pr-muted);font-size:12px;margin-top:3px;overflow-wrap:anywhere}
#pit-roles .pr-tag{display:inline-flex;align-items:center;gap:5px;padding:4px 8px;font-size:11px;font-weight:650;border-radius:6px;background:var(--pr-soft);color:#52645a;white-space:nowrap}
#pit-roles .pr-tag-system{background:var(--pr-green);color:var(--pr-dark)}
#pit-roles .pr-tag-custom{background:#e7f0f5;color:#365f77}
#pit-roles .pr-status{display:inline-flex;align-items:center;gap:6px;font-size:11px;font-weight:650;padding:4px 9px;border-radius:99px;background:var(--pr-green);color:var(--pr-dark);white-space:nowrap}
#pit-roles .pr-status-off{background:#eef0ec;color:#69716a}
#pit-roles .pr-dot{width:6px;height:6px;border-radius:50%;background:currentColor}
#pit-roles .pr-num{font-weight:700;font-variant-numeric:tabular-nums lining-nums}
#pit-roles .pr-foot{padding:15px 20px;border-top:1px solid var(--pr-border);color:var(--pr-muted);font-size:12px;display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap}
#pit-roles .pr-hint{color:var(--pr-muted);font-size:12px;line-height:1.55}
#pit-roles .pr-note{display:flex;align-items:flex-start;gap:9px;background:var(--pr-soft);border:1px solid var(--pr-border);padding:13px 15px;color:#52645a;font-size:13px;border-radius:9px;line-height:1.55}
#pit-roles .pr-note .pr-icon{margin-top:1px}
#pit-roles .pr-notice{padding:12px 16px;border-radius:9px;border:1px solid #c9d9cb;background:#edf5ed;color:var(--pr-dark);font-size:13px;margin-bottom:16px}
#pit-roles .pr-error{background:#f8ecee;color:var(--danger);border-color:#ebcbd0}
#pit-roles .pr-error ul{margin:5px 0 0;padding-left:20px}
#pit-roles .pr-list-note{margin-top:17px;display:flex;align-items:center;gap:9px;color:var(--pr-muted);font-size:12px}
#pit-roles .pr-back{display:inline-flex;align-items:center;gap:8px;color:var(--pr-muted);text-decoration:none;font-size:13px;font-weight:650;margin-bottom:17px}
#pit-roles .pr-back:hover{color:var(--pr-primary)}
#pit-roles .pr-form-wrap{max-width:1120px}
#pit-roles .pr-section{padding:24px;border-bottom:1px solid var(--pr-border)}
#pit-roles .pr-section:last-child{border-bottom:0}
#pit-roles .pr-section-head{font-weight:700;font-size:16px;margin-bottom:20px}
#pit-roles .pr-section-head h2{font-size:16px;margin:0;letter-spacing:-.1px}
#pit-roles .pr-form-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}
#pit-roles .pr-form-grid .pr-full{grid-column:1/-1}
#pit-roles .pr-form-grid .pr-label{font-size:13px;color:var(--pr-ink)}
#pit-roles .pr-required{color:var(--pr-danger)}
#pit-roles textarea.pr-control{height:87px;resize:vertical;padding:10px 12px}
#pit-roles .pr-form-grid .pr-hint{margin:7px 0 0}
#pit-roles .pr-readonly{background:var(--pr-soft);color:var(--pr-muted)}
#pit-roles .pr-field-error{font-size:12px;color:var(--pr-danger);margin-top:5px}
#pit-roles .pr-perm-head{display:flex;justify-content:space-between;align-items:center;gap:12px;flex-wrap:wrap;margin-bottom:12px}
#pit-roles .pr-perm-head .pr-section-head{margin:0}
#pit-roles .pr-selected{font-size:12px;font-weight:650;color:var(--pr-dark);background:var(--pr-green);border-radius:7px;padding:5px 10px}
#pit-roles .pr-matrix-wrap{border:1px solid var(--pr-border);border-radius:10px;overflow:hidden;margin-top:15px}
#pit-roles .pr-matrix{min-width:690px;table-layout:fixed}
#pit-roles .pr-matrix th,#pit-roles .pr-matrix td{text-align:center;padding:12px 8px}
#pit-roles .pr-matrix th:first-child,#pit-roles .pr-matrix td:first-child{text-align:left;width:195px;padding-left:18px}
#pit-roles .pr-matrix th{border-top:0}
#pit-roles .pr-matrix td{height:51px}
#pit-roles .pr-module-name{display:flex;align-items:center;gap:9px;font-size:12.5px;font-weight:700}
#pit-roles .pr-module-name .pr-icon{width:16px;color:var(--pr-muted)}
#pit-roles .pr-check{appearance:none;-webkit-appearance:none;display:inline-grid;place-content:center;border:1.5px solid #becdc0;border-radius:5px;width:19px;height:19px;background:white;cursor:pointer;vertical-align:middle;margin:0;box-shadow:none}
#pit-roles .pr-check:checked{background:var(--pr-primary);border-color:var(--pr-primary)}
#pit-roles .pr-check:checked::after{content:"";width:8px;height:4px;border-left:2px solid white;border-bottom:2px solid white;transform:rotate(-45deg) translateY(-1px)}
#pit-roles .pr-check:disabled{opacity:.8;cursor:default}
#pit-roles .pr-na{color:#abb7ac;font-size:17px}
#pit-roles .pr-matrix-footer{padding:13px 18px;border-top:1px solid var(--pr-border);font-size:11.5px;color:var(--pr-muted);display:flex;gap:16px;flex-wrap:wrap}
#pit-roles .pr-matrix-footer span{display:inline-flex;align-items:center;gap:6px}
#pit-roles .pr-tiny-check{display:inline-grid;place-items:center;color:white;border-radius:4px;background:var(--pr-primary);width:13px;height:13px;font-size:10px}
#pit-roles .pr-perm-note{margin-top:13px}
#pit-roles .pr-form-foot{padding:16px 24px;display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;border-top:1px solid var(--pr-border)}
#pit-roles .pr-form-foot .pr-actions{margin-left:auto}
#pit-roles .pr-activate{display:flex;align-items:flex-start;gap:10px;font-size:13px;cursor:pointer}
#pit-roles .pr-activate input{accent-color:var(--pr-primary);width:17px;height:17px;flex:none;margin:2px 0 0;appearance:auto}
#pit-roles .pr-activate b{display:block}
#pit-roles .pr-activate .pr-hint{display:block;margin-top:4px}
#pit-roles .pr-state-row{display:flex;justify-content:space-between;align-items:center;gap:16px;flex-wrap:wrap}
#pit-roles .pr-state-row h3{font-size:14px;margin:0 0 5px}
#pit-roles .pr-state-row p{font-size:13px;color:var(--pr-muted);margin:0;max-width:640px}
#pit-roles .pr-meta{display:flex;gap:12px;align-items:center;flex-wrap:wrap;padding:18px 20px;margin-bottom:18px}
#pit-roles .pr-meta .pr-mark{width:44px;height:44px}
#pit-roles .pr-meta h2{font-size:17px;margin:0}
#pit-roles .pr-meta-copy{flex:1;min-width:0}
#pit-roles .pr-meta-stat{padding-left:19px;border-left:1px solid var(--pr-border)}
#pit-roles .pr-meta-stat strong{display:block;font-size:20px;line-height:1.3}
#pit-roles .pr-perm-layout{display:grid;grid-template-columns:minmax(0,1fr) 255px;align-items:start;gap:18px}
#pit-roles .pr-reserved{margin-top:16px}
#pit-roles .pr-reserved-table{min-width:430px}
#pit-roles .pr-reserved-table th:not(:first-child),#pit-roles .pr-reserved-table td:not(:first-child){text-align:center;width:88px}
#pit-roles .pr-summary{padding:18px}
#pit-roles .pr-summary h2{font-size:15px;margin:0 0 14px}
#pit-roles .pr-summary-total{font-size:32px;line-height:1.2;font-weight:750;letter-spacing:-1px}
#pit-roles .pr-summary-track{height:7px;background:var(--pr-soft);border-radius:99px;overflow:hidden;margin:12px 0 14px}
#pit-roles .pr-summary-track span{display:block;background:var(--pr-primary);height:100%;border-radius:99px}
#pit-roles .pr-summary dl{margin:0}
#pit-roles .pr-summary dl div{display:flex;justify-content:space-between;gap:9px;border-bottom:1px solid var(--pr-border);padding:9px 0;font-size:12px}
#pit-roles .pr-summary dt{color:var(--pr-muted)}
#pit-roles .pr-summary dd{margin:0;font-weight:700}
#pit-roles .pr-summary .pr-actions{display:grid;gap:8px;margin-top:16px}
#pit-roles .pr-summary .pr-btn{width:100%}
#pit-roles .pr-summary .pr-hint{margin-top:12px}
#pit-roles .pr-empty{text-align:center;padding:40px 20px;color:var(--pr-muted)}
#pit-roles .pr-empty strong{display:block;color:var(--pr-ink);margin-bottom:4px}
@media(max-width:1200px){#pit-roles .pr-perm-layout{grid-template-columns:1fr}#pit-roles .pr-summary .pr-actions{display:flex;justify-content:flex-end}#pit-roles .pr-summary .pr-btn{width:auto}}
@media(max-width:1050px){#pit-roles .pr-filters{grid-template-columns:repeat(2,minmax(0,1fr))}#pit-roles .pr-filters .pr-actions{justify-content:flex-end}}
@media(max-width:620px){#pit-roles .pr-filters,#pit-roles .pr-form-grid{grid-template-columns:minmax(0,1fr)}#pit-roles .pr-section{padding:18px}#pit-roles .pr-form-foot{padding:15px 18px}#pit-roles .pr-form-foot .pr-actions{width:100%}#pit-roles .pr-form-foot .pr-btn{flex:1}#pit-roles .pr-meta-stat{border:0;padding-left:0}#pit-roles .pr-summary .pr-actions{display:grid}#pit-roles .pr-summary .pr-btn{width:100%}}
</style>
