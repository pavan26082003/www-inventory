<section class="pm-ui-page pm-messages-page" data-pm-page-root="messages">
    <style>
        .pm-messages-page{--pm-msg-on-primary:#fff;display:flex;flex-direction:column;min-height:640px;height:calc(100vh - 118px);overflow:hidden}
        .pm-messages-page .pm-msg-page-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:10px;flex:0 0 auto}
        .pm-messages-page .pm-msg-head-copy{max-width:720px}
        .pm-messages-page .pm-msg-head-actions{display:flex;gap:7px;align-items:center;flex-wrap:wrap;justify-content:flex-end}
        .pm-messages-page .pm-msg-unread-summary{display:inline-flex;align-items:center;gap:6px;min-height:34px;padding:0 10px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);color:var(--pm-text-muted);font-size:12px;white-space:nowrap}
        .pm-messages-page .pm-msg-unread-summary strong{color:var(--pm-text);font-weight:650}
        .pm-messages-page .pm-msg-layout{display:grid;grid-template-columns:300px minmax(0,1fr);min-height:0;flex:1;border:1px solid var(--pm-border);border-radius:var(--pm-radius-card);background:var(--pm-surface);overflow:hidden;position:relative}
        .pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:300px minmax(0,1fr) 310px}
        .pm-messages-page .pm-msg-nav{min-width:0;border-right:1px solid var(--pm-border);display:flex;flex-direction:column;min-height:0;background:var(--pm-surface)}
        .pm-messages-page .pm-msg-nav-head{padding:10px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface)}
        .pm-messages-page .pm-msg-type-tabs{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:4px;margin-bottom:9px;padding:3px;border:1px solid var(--pm-border);border-radius:7px;background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-type-tab{min-width:0;min-height:34px;display:flex;align-items:center;justify-content:center;gap:6px;padding:6px 7px;border:1px solid transparent;border-radius:5px;background:transparent;color:var(--pm-text-muted);font:inherit;font-size:11px;font-weight:650;cursor:pointer;white-space:nowrap}
        .pm-messages-page .pm-msg-type-tab:hover{color:var(--pm-text);background:var(--pm-surface)}
        .pm-messages-page .pm-msg-type-tab.is-active{color:var(--pm-primary);background:var(--pm-surface);border-color:var(--pm-border)}
        .pm-messages-page .pm-msg-type-tab svg{width:15px;height:15px;flex:0 0 auto}
        .pm-messages-page .pm-msg-tab-count{display:inline-grid;place-items:center;min-width:18px;height:18px;padding:0 5px;border-radius:9px;background:var(--pm-surface-soft);border:1px solid var(--pm-border);color:var(--pm-text-muted);font-size:9px;font-weight:700}
        .pm-messages-page .pm-msg-type-tab.is-active .pm-msg-tab-count{background:var(--pm-primary-soft);border-color:var(--pm-primary);color:var(--pm-primary)}
        .pm-messages-page .pm-msg-search{position:relative;display:flex;align-items:center}
        .pm-messages-page .pm-msg-search>i,.pm-messages-page .pm-msg-search>svg{position:absolute;left:10px;width:15px;height:15px;color:var(--pm-text-muted);pointer-events:none}
        .pm-messages-page .pm-msg-search input{width:100%;min-height:36px;padding:7px 10px 7px 33px;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);color:var(--pm-text);font:inherit;font-size:12px;outline:none}
        .pm-messages-page .pm-msg-search input:focus{border-color:var(--pm-primary);box-shadow:0 0 0 2px var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-nav-summary{display:flex;align-items:center;justify-content:space-between;gap:8px;padding:10px 10px 6px;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-nav-summary strong{color:var(--pm-text);font-size:12px;font-weight:650}
        .pm-messages-page .pm-msg-nav-summary span{font-size:10px;white-space:nowrap}
        .pm-messages-page .pm-msg-nav-scroll{overflow:auto;min-height:0;flex:1;padding:4px 7px 8px}
        .pm-messages-page .pm-msg-list{display:grid;gap:2px}
        .pm-messages-page .pm-msg-thread{width:100%;display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:9px;align-items:center;padding:8px;border:1px solid transparent;border-radius:6px;background:transparent;color:var(--pm-text);text-align:left;cursor:pointer;font:inherit}
        .pm-messages-page .pm-msg-thread:hover{background:var(--pm-surface-soft);border-color:var(--pm-border)}
        .pm-messages-page .pm-msg-thread.is-active{background:var(--pm-primary-soft);border-color:var(--pm-primary)}
        .pm-messages-page .pm-msg-avatar{width:34px;height:34px;border-radius:8px;display:grid;place-items:center;background:var(--pm-surface-soft);border:1px solid var(--pm-border);color:var(--pm-primary);font-weight:700;font-size:12px;flex:0 0 auto}
        .pm-messages-page .pm-msg-avatar.team{color:var(--pm-info)}
        .pm-messages-page .pm-msg-avatar.project{color:var(--pm-success)}
        .pm-messages-page .pm-msg-avatar svg{width:17px;height:17px}
        .pm-messages-page .pm-msg-thread-copy{min-width:0}
        .pm-messages-page .pm-msg-thread-copy strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;font-weight:650;color:var(--pm-text)}
        .pm-messages-page .pm-msg-thread-copy small{display:block;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:10px;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-thread-meta{display:grid;justify-items:end;align-self:stretch;align-content:center;gap:4px;min-width:44px}
        .pm-messages-page .pm-msg-thread-time{font-size:9px;color:var(--pm-text-muted);white-space:nowrap}
        .pm-messages-page .pm-msg-badge{display:inline-grid;place-items:center;min-width:19px;height:19px;padding:0 5px;border-radius:10px;background:var(--pm-primary);color:var(--pm-msg-on-primary);font-size:9px;font-weight:700}
        .pm-messages-page .pm-msg-empty-list{padding:24px 10px;color:var(--pm-text-muted);font-size:11px;line-height:1.45;text-align:center}
        .pm-messages-page .pm-msg-workspace{min-width:0;min-height:0;display:flex;flex-direction:column;background:var(--pm-surface)}
        .pm-messages-page .pm-msg-empty-state{flex:1;display:grid;place-items:center;padding:28px;text-align:center;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-empty-state[hidden]{display:none}
        .pm-messages-page .pm-msg-empty-state>div{max-width:420px}
        .pm-messages-page .pm-msg-empty-icon{width:46px;height:46px;margin:0 auto 12px;display:grid;place-items:center;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface-soft);color:var(--pm-primary)}
        .pm-messages-page .pm-msg-empty-icon svg{width:21px;height:21px}
        .pm-messages-page .pm-msg-empty-state strong{display:block;color:var(--pm-text);font-size:15px;font-weight:650;margin-bottom:5px}
        .pm-messages-page .pm-msg-empty-state p{margin:0;font-size:12px;line-height:1.5}
        .pm-messages-page .pm-msg-chat{display:flex;flex-direction:column;min-height:0;flex:1}
        .pm-messages-page .pm-msg-chat[hidden]{display:none}
        .pm-messages-page .pm-msg-chat-head{display:flex;align-items:center;gap:9px;padding:9px 11px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface);flex:0 0 auto}
        .pm-messages-page .pm-msg-mobile-back{display:none}
        .pm-messages-page .pm-msg-chat-title{min-width:0;flex:1}
        .pm-messages-page .pm-msg-chat-title strong{display:block;color:var(--pm-text);font-size:13px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-chat-title span{display:block;margin-top:2px;color:var(--pm-text-muted);font-size:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-chat-tools{display:flex;align-items:center;gap:6px}
        .pm-messages-page .pm-msg-chat-search{width:min(220px,25vw)}
        .pm-messages-page .pm-msg-icon-btn{width:36px;height:36px;padding:0;display:inline-grid;place-items:center}
        .pm-messages-page .pm-msg-icon-btn svg{width:16px;height:16px}
        .pm-messages-page .pm-msg-message-list{min-height:0;flex:1;overflow:auto;padding:16px 18px;display:flex;flex-direction:column;gap:9px;background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-loading{margin:auto;color:var(--pm-text-muted);font-size:12px}
        .pm-messages-page .pm-msg-message-row{display:flex;align-items:flex-end;gap:8px;max-width:78%}
        .pm-messages-page .pm-msg-message-row.is-mine{align-self:flex-end;flex-direction:row-reverse}
        .pm-messages-page .pm-msg-message-row.is-deep-linked .pm-msg-message-card{outline:2px solid var(--pm-primary);outline-offset:2px}
        .pm-messages-page .pm-msg-bubble-avatar{width:28px;height:28px;border-radius:7px;display:grid;place-items:center;background:var(--pm-surface);border:1px solid var(--pm-border);color:var(--pm-text-muted);font-size:10px;font-weight:700;flex:0 0 auto}
        .pm-messages-page .pm-msg-message-card{min-width:0;max-width:100%;padding:8px 10px;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface);color:var(--pm-text)}
        .pm-messages-page .pm-msg-message-row.is-mine .pm-msg-message-card{background:var(--pm-primary-soft);border-color:var(--pm-primary)}
        .pm-messages-page .pm-msg-message-meta{display:flex;align-items:center;gap:7px;flex-wrap:wrap;margin-bottom:4px;color:var(--pm-text-muted);font-size:10px}
        .pm-messages-page .pm-msg-message-meta strong{color:var(--pm-text);font-size:11px;font-weight:650}
        .pm-messages-page .pm-msg-message-body{font-size:12px;line-height:1.5;overflow-wrap:anywhere;white-space:pre-wrap}
        .pm-messages-page .pm-msg-mention{display:inline-block;padding:0 3px;border-radius:4px;background:var(--pm-primary-soft);color:var(--pm-primary);font-weight:650;white-space:nowrap}
        .pm-messages-page .pm-msg-reply-ref{margin-bottom:6px;padding:6px 7px;border-left:2px solid var(--pm-primary);background:var(--pm-surface-soft);color:var(--pm-text-muted);font-size:10px;line-height:1.35;overflow:hidden}
        .pm-messages-page .pm-msg-reply-ref strong{color:var(--pm-text);font-weight:650}
        .pm-messages-page .pm-msg-message-actions{display:flex;gap:4px;margin-top:6px;opacity:.55;transition:opacity .15s ease;flex-wrap:wrap}
        .pm-messages-page .pm-msg-message-row:hover .pm-msg-message-actions,.pm-messages-page .pm-msg-message-row:focus-within .pm-msg-message-actions{opacity:1}
        .pm-messages-page .pm-msg-message-actions button{border:0;background:transparent;color:var(--pm-text-muted);font:inherit;font-size:9px;padding:2px 4px;cursor:pointer}
        .pm-messages-page .pm-msg-message-actions button:hover{color:var(--pm-primary)}
        .pm-messages-page .pm-msg-message-actions button.is-danger:hover{color:var(--pm-danger)}
        .pm-messages-page .pm-msg-message-actions button.is-active{color:var(--pm-primary);font-weight:700}
        .pm-messages-page .pm-msg-reactions{display:flex;align-items:center;gap:4px;flex-wrap:wrap;margin-top:7px}
        .pm-messages-page .pm-msg-reaction-chip{display:inline-flex;align-items:center;gap:4px;min-height:24px;padding:2px 7px;border:1px solid var(--pm-border);border-radius:12px;background:var(--pm-surface-soft);color:var(--pm-text-muted);font:inherit;font-size:10px;cursor:pointer}
        .pm-messages-page .pm-msg-reaction-chip:hover{border-color:var(--pm-primary);color:var(--pm-primary)}
        .pm-messages-page .pm-msg-reaction-chip.is-active{border-color:var(--pm-primary);background:var(--pm-primary-soft);color:var(--pm-primary);font-weight:700}
        .pm-messages-page .pm-msg-reaction-chip:disabled{cursor:default;opacity:.85}
        .pm-messages-page .pm-msg-reaction-quick{display:inline-flex;align-items:center;gap:1px;margin-left:1px;padding-left:4px;border-left:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-reaction-quick button{font-size:12px;line-height:1;padding:2px 3px}
        .pm-messages-page .pm-msg-message-state{display:inline-flex;align-items:center;gap:3px;color:var(--pm-primary);font-size:9px;font-weight:650}
        .pm-messages-page .pm-msg-message-state svg{width:11px;height:11px}
        .pm-messages-page .pm-msg-deleted{font-style:italic;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-attachments{display:grid;gap:5px;margin-top:7px}
        .pm-messages-page .pm-msg-attachment{display:flex;align-items:center;gap:7px;min-width:0;padding:6px 7px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-text);text-decoration:none;font-size:10px}
        .pm-messages-page .pm-msg-attachment:hover{border-color:var(--pm-primary)}
        .pm-messages-page .pm-msg-attachment i,.pm-messages-page .pm-msg-attachment svg{width:14px;height:14px;flex:0 0 auto;color:var(--pm-primary)}
        .pm-messages-page .pm-msg-attachment span{min-width:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;flex:1}
        .pm-messages-page .pm-msg-attachment small{color:var(--pm-text-muted);white-space:nowrap}
        .pm-messages-page .pm-msg-edit-box{display:grid;gap:6px}
        .pm-messages-page .pm-msg-edit-box textarea{width:min(520px,65vw);min-height:72px;resize:vertical;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-text);font:inherit;font-size:12px;padding:8px;outline:none}
        .pm-messages-page .pm-msg-edit-actions{display:flex;gap:6px;justify-content:flex-end}
        .pm-messages-page .pm-msg-reply-banner{display:flex;align-items:flex-start;gap:8px;padding:7px 11px;border-top:1px solid var(--pm-border);background:var(--pm-surface-soft);flex:0 0 auto}
        .pm-messages-page .pm-msg-reply-banner[hidden]{display:none}
        .pm-messages-page .pm-msg-reply-banner-copy{min-width:0;flex:1}
        .pm-messages-page .pm-msg-reply-banner-copy strong{display:block;color:var(--pm-text);font-size:10px;font-weight:650}
        .pm-messages-page .pm-msg-reply-banner-copy span{display:block;margin-top:2px;color:var(--pm-text-muted);font-size:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-file-preview{display:flex;gap:6px;flex-wrap:wrap;padding:7px 11px 0;background:var(--pm-surface)}
        .pm-messages-page .pm-msg-file-preview[hidden]{display:none}
        .pm-messages-page .pm-msg-file-chip{display:inline-flex;align-items:center;gap:5px;max-width:220px;padding:4px 6px;border:1px solid var(--pm-border);border-radius:5px;background:var(--pm-surface-soft);font-size:10px;color:var(--pm-text)}
        .pm-messages-page .pm-msg-file-chip span{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-file-chip.is-failed{border-color:var(--pm-danger,#dc2626);color:var(--pm-danger,#dc2626);background:rgba(220,38,38,.08)}
        .pm-messages-page .pm-msg-file-note{display:block;width:100%;margin-bottom:4px;font-size:10px;font-weight:600;color:var(--pm-danger,#dc2626)}
        .pm-messages-page .pm-msg-composer{position:relative;display:grid;grid-template-columns:auto minmax(0,1fr) auto auto;gap:8px;align-items:end;padding:9px 11px;border-top:1px solid var(--pm-border);background:var(--pm-surface);flex:0 0 auto}
        .pm-messages-page .pm-msg-composer textarea{width:100%;min-height:38px;max-height:112px;resize:none;border:1px solid var(--pm-border);border-radius:var(--pm-radius-control);background:var(--pm-surface);color:var(--pm-text);font:inherit;font-size:12px;line-height:1.4;padding:9px 10px;outline:none}
        .pm-messages-page .pm-msg-composer textarea:focus{border-color:var(--pm-primary);box-shadow:0 0 0 2px var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-composer button{height:38px}
        .pm-messages-page .pm-msg-mention-menu{position:absolute;left:56px;right:64px;bottom:54px;z-index:8;max-height:220px;overflow:auto;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface);box-shadow:var(--pm-shadow-md);padding:5px}
        .pm-messages-page .pm-msg-mention-menu[hidden]{display:none}
        .pm-messages-page .pm-msg-mention-item{width:100%;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:7px;border:0;border-radius:6px;background:transparent;color:var(--pm-text);font:inherit;text-align:left;cursor:pointer}
        .pm-messages-page .pm-msg-mention-item:hover{background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-mention-item strong{font-size:11px;font-weight:650}
        .pm-messages-page .pm-msg-mention-item span{font-size:10px;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-readonly{padding:9px 11px;border-top:1px solid var(--pm-border);background:var(--pm-warning-soft);color:var(--pm-warning);font-size:11px}
        .pm-messages-page .pm-msg-contexts{display:grid;gap:6px;margin-top:7px}
        .pm-messages-page .pm-msg-context-card{display:grid;grid-template-columns:30px minmax(0,1fr) auto;gap:8px;align-items:center;width:100%;padding:8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface-soft);color:var(--pm-text);text-align:left;font:inherit}
        .pm-messages-page button.pm-msg-context-card{cursor:pointer}
        .pm-messages-page button.pm-msg-context-card:hover{border-color:var(--pm-primary);background:var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-context-card.is-restricted{grid-template-columns:30px minmax(0,1fr);cursor:default;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-context-icon{width:30px;height:30px;display:grid;place-items:center;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-primary)}
        .pm-messages-page .pm-msg-context-icon svg{width:15px;height:15px}
        .pm-messages-page .pm-msg-context-copy{min-width:0}
        .pm-messages-page .pm-msg-context-copy strong{display:block;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:10px;font-weight:650;color:var(--pm-text)}
        .pm-messages-page .pm-msg-context-copy span{display:block;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:9px;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-context-relation{font-size:8px;text-transform:uppercase;letter-spacing:.04em;color:var(--pm-text-muted);white-space:nowrap}
        .pm-messages-page .pm-msg-details{display:none;min-width:0;min-height:0;border-left:1px solid var(--pm-border);background:var(--pm-surface);flex-direction:column}
        .pm-messages-page.is-details-open .pm-msg-details{display:flex}
        .pm-messages-page .pm-msg-details-head{height:53px;display:flex;align-items:center;justify-content:space-between;gap:8px;padding:0 12px;border-bottom:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-details-head strong{font-size:12px;font-weight:650;color:var(--pm-text)}
        .pm-messages-page .pm-msg-details-scroll{min-height:0;overflow:auto;padding:12px}
        .pm-messages-page .pm-msg-detail-identity{display:grid;grid-template-columns:42px minmax(0,1fr);gap:10px;align-items:center;padding-bottom:12px;border-bottom:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-detail-identity .pm-msg-avatar{width:42px;height:42px}
        .pm-messages-page .pm-msg-detail-identity strong{display:block;font-size:12px;font-weight:650;color:var(--pm-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-detail-identity span{display:block;margin-top:3px;font-size:10px;color:var(--pm-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-detail-section{padding:12px 0;border-bottom:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-detail-section:last-child{border-bottom:0}
        .pm-messages-page .pm-msg-detail-section-head{display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px}
        .pm-messages-page .pm-msg-detail-section-head strong{font-size:10px;text-transform:uppercase;letter-spacing:.05em;color:var(--pm-text-muted);font-weight:700}
        .pm-messages-page .pm-msg-detail-section-head span{font-size:9px;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-member-stack{display:flex;align-items:center;flex-wrap:wrap;gap:5px}
        .pm-messages-page .pm-msg-member-dot{width:30px;height:30px;border-radius:8px;display:grid;place-items:center;border:1px solid var(--pm-border);background:var(--pm-surface-soft);font-size:9px;font-weight:700;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-detail-list{display:grid;gap:5px}
        .pm-messages-page .pm-msg-detail-item{display:grid;grid-template-columns:28px minmax(0,1fr);gap:7px;align-items:center;padding:7px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface-soft);color:var(--pm-text);text-decoration:none;font:inherit;text-align:left}
        .pm-messages-page button.pm-msg-detail-item{width:100%;cursor:pointer}
        .pm-messages-page .pm-msg-detail-item:hover{border-color:var(--pm-primary);background:var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-detail-icon{width:28px;height:28px;display:grid;place-items:center;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-primary)}
        .pm-messages-page .pm-msg-detail-icon svg{width:14px;height:14px}
        .pm-messages-page .pm-msg-detail-copy{min-width:0}
        .pm-messages-page .pm-msg-detail-copy strong{display:block;font-size:10px;font-weight:650;color:var(--pm-text);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-detail-copy span{display:block;margin-top:2px;font-size:9px;color:var(--pm-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-detail-empty{font-size:10px;line-height:1.45;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-modal-backdrop{position:fixed;inset:0;z-index:1200;display:grid;place-items:center;padding:18px;background:rgba(15,23,42,.42)}
        .pm-messages-page .pm-msg-modal-backdrop[hidden]{display:none}
        .pm-messages-page .pm-msg-modal{width:min(520px,100%);max-height:min(680px,90vh);display:flex;flex-direction:column;border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface);box-shadow:var(--pm-shadow-md);overflow:hidden}
        .pm-messages-page .pm-msg-modal-head{display:flex;align-items:center;justify-content:space-between;gap:10px;padding:12px 14px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-modal-head strong{font-size:14px;color:var(--pm-text);font-weight:650}
        .pm-messages-page .pm-msg-modal-body{display:grid;gap:10px;padding:12px;min-height:0}
        .pm-messages-page .pm-msg-user-results{overflow:auto;max-height:420px;display:grid;gap:5px}
        .pm-messages-page .pm-msg-user-row{display:grid;grid-template-columns:36px minmax(0,1fr) auto;gap:9px;align-items:center;padding:8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);cursor:pointer}
        .pm-messages-page .pm-msg-user-row:hover{border-color:var(--pm-primary);background:var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-user-copy strong{display:block;color:var(--pm-text);font-size:12px;font-weight:650}
        .pm-messages-page .pm-msg-user-copy small{display:block;color:var(--pm-text-muted);font-size:11px;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-saved-results{min-height:120px;max-height:520px;overflow:auto;display:grid;gap:6px}
        .pm-messages-page .pm-msg-saved-row{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:9px;align-items:center;width:100%;padding:8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-text);text-align:left;font:inherit}
        .pm-messages-page .pm-msg-saved-row:hover{border-color:var(--pm-primary);background:var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-saved-row-main{min-width:0;padding:0;border:0;background:transparent;color:inherit;text-align:left;font:inherit;cursor:pointer}
        .pm-messages-page .pm-msg-saved-row-main strong{display:block;font-size:11px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-saved-row-main span{display:block;margin-top:2px;font-size:10px;color:var(--pm-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-saved-row-actions{display:flex;align-items:center;gap:4px}
        .pm-messages-page .pm-msg-utility-results{min-height:120px;max-height:430px;overflow:auto;display:grid;gap:6px}
        .pm-messages-page .pm-msg-utility-row{display:grid;grid-template-columns:34px minmax(0,1fr) auto;gap:9px;align-items:center;padding:8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface);color:var(--pm-text)}
        .pm-messages-page .pm-msg-utility-row.is-failed{border-color:var(--pm-danger);background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-utility-main{min-width:0}
        .pm-messages-page button.pm-msg-utility-main{padding:0;border:0;background:transparent;color:inherit;text-align:left;font:inherit;cursor:pointer}
        .pm-messages-page .pm-msg-utility-main strong{display:block;font-size:11px;font-weight:650;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-utility-main span{display:block;margin-top:2px;font-size:10px;color:var(--pm-text-muted);overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-utility-actions{display:flex;align-items:center;gap:4px}
        .pm-messages-page .pm-msg-schedule-form{display:grid;gap:10px}
        .pm-messages-page .pm-msg-schedule-copy{font-size:11px;line-height:1.45;color:var(--pm-text-muted);padding:8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-schedule-copy strong{display:block;color:var(--pm-text);font-weight:650;margin-bottom:3px}
        .pm-messages-page .pm-msg-form-grid{display:grid;grid-template-columns:minmax(0,1fr) 160px;gap:8px}
        .pm-messages-page .pm-msg-form-grid .pm-field{margin:0}
        .pm-messages-page .pm-msg-quick-times{display:flex;gap:6px;flex-wrap:wrap}
        .pm-messages-page .pm-msg-quick-times button{min-height:30px}
        .pm-messages-page .pm-msg-worker-note{display:flex;gap:7px;align-items:flex-start;padding:8px;border:1px solid var(--pm-border);border-radius:6px;background:var(--pm-surface-soft);font-size:10px;line-height:1.45;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-worker-note svg{width:14px;height:14px;flex:0 0 auto;margin-top:1px;color:var(--pm-primary)}
        @media(max-width:620px){.pm-messages-page .pm-msg-form-grid{grid-template-columns:1fr}}
        @media(max-width:1180px){.pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:290px minmax(0,1fr)}.pm-messages-page .pm-msg-details{position:absolute;z-index:7;top:0;right:0;bottom:0;width:min(330px,42vw);box-shadow:var(--pm-shadow-md)}.pm-messages-page .pm-msg-chat-search{width:180px}}
        @media(max-width:900px){.pm-messages-page .pm-msg-layout{grid-template-columns:270px minmax(0,1fr)}.pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:270px minmax(0,1fr)}.pm-messages-page .pm-msg-chat-search{display:none}.pm-messages-page .pm-msg-message-row{max-width:88%}}
        @media(max-width:760px){.pm-messages-page{height:calc(100vh - 90px);max-height:none}.pm-messages-page .pm-msg-page-head{margin-bottom:8px}.pm-messages-page .pm-msg-unread-summary{display:none}.pm-messages-page .pm-msg-layout,.pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:1fr}.pm-messages-page .pm-msg-nav{border-right:0}.pm-messages-page.is-chat-open .pm-msg-nav{display:none}.pm-messages-page:not(.is-chat-open) .pm-msg-workspace{display:none}.pm-messages-page .pm-msg-mobile-back{display:inline-grid}.pm-messages-page .pm-msg-message-row{max-width:94%}.pm-messages-page .pm-msg-message-list{padding:12px 9px}.pm-messages-page .pm-msg-composer{padding:8px}.pm-messages-page .pm-msg-mention-menu{left:50px;right:56px;bottom:51px}.pm-messages-page .pm-msg-details{position:absolute;inset:0;width:100%;z-index:10}.pm-messages-page .pm-msg-type-tab{font-size:10px}.pm-messages-page .pm-msg-tab-count{display:none}}
    </style>

    <style>
        /* Selected Messages design: TCS-inspired PMS Enterprise Indigo, responsive from desktop to mobile. */
        .pm-messages-page{
            --pm-msg-nav-w:286px;
            --pm-msg-detail-w:304px;
            --pm-msg-control-h:38px;
            --pm-msg-radius:var(--pm-radius-card);
            --pm-msg-control-radius:var(--pm-radius-control);
            width:100%;
            height:calc(100dvh - 140px);
            min-height:560px;
            gap:10px;
            container-type:inline-size;
            container-name:pmMessages;
            overflow:hidden;
        }
        @supports selector(.pm-main:has(.pm-messages-page)){
            .pm-main:has(.pm-messages-page){overflow:hidden!important}
            .pm-page-host:has(.pm-messages-page){height:100%;max-width:none;overflow:visible}
            .pm-messages-page{height:100%;min-height:0}
        }

        /* Compact command row: selected reference keeps the workspace, not a large page hero, in focus. */
        .pm-messages-page .pm-msg-command-row{
            flex:0 0 auto;
            min-height:48px;
            display:flex;
            align-items:center;
            justify-content:space-between;
            gap:16px;
            border-bottom:1px solid var(--pm-border);
        }
        .pm-messages-page .pm-msg-mobile-title{display:none;margin:0;color:var(--pm-text);font-size:20px;font-weight:650;letter-spacing:-.02em}
        .pm-messages-page .pm-msg-head-actions{display:flex;align-items:center;justify-content:flex-end;gap:6px;flex-wrap:nowrap}
        .pm-messages-page .pm-msg-unread-summary{
            min-height:36px;
            padding:0 10px;
            border-radius:var(--pm-msg-control-radius);
            background:var(--pm-surface);
            font-size:11px;
        }
        .pm-messages-page .pm-msg-unread-summary svg{width:15px;height:15px}
        .pm-messages-page .pm-msg-head-actions .pm-btn{min-height:36px;height:36px;border-radius:var(--pm-msg-control-radius);font-size:11px}
        .pm-messages-page .pm-msg-head-menu{position:relative}
        .pm-messages-page .pm-msg-head-menu>summary{
            list-style:none;
            width:36px;height:36px;
            display:grid;place-items:center;
            border:1px solid var(--pm-border);
            border-radius:var(--pm-msg-control-radius);
            background:var(--pm-surface);
            color:var(--pm-text-muted);
            cursor:pointer;
        }
        .pm-messages-page .pm-msg-head-menu>summary::-webkit-details-marker,
        .pm-messages-page .pm-msg-message-more>summary::-webkit-details-marker{display:none}
        .pm-messages-page .pm-msg-head-menu>summary:hover,
        .pm-messages-page .pm-msg-head-menu[open]>summary{background:var(--pm-surface-soft);color:var(--pm-primary);border-color:var(--pm-primary)}
        .pm-messages-page .pm-msg-head-menu-panel{
            position:absolute;right:0;top:42px;z-index:60;width:220px;
            padding:5px;border:1px solid var(--pm-border);border-radius:var(--pm-msg-radius);
            background:var(--pm-surface);box-shadow:var(--pm-shadow-md)
        }
        .pm-messages-page .pm-msg-head-menu-panel button{
            width:100%;min-height:34px;padding:7px 9px;display:flex;align-items:center;gap:9px;
            border:0;border-radius:5px;background:transparent;color:var(--pm-text);
            font:inherit;font-size:11px;text-align:left;cursor:pointer
        }
        .pm-messages-page .pm-msg-head-menu-panel button:hover{background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-head-menu-panel svg{width:15px;height:15px;color:var(--pm-text-muted)}
        .pm-messages-page .pm-msg-head-menu-sep{height:1px;margin:4px 2px;background:var(--pm-border)}

        /* Underline tabs match the selected concept and preserve DMs / Teams / Projects. */
        .pm-messages-page .pm-msg-scope-tabs{
            min-width:0;width:auto;margin:0;padding:0;
            display:flex;align-items:stretch;gap:28px;
            border:0;border-radius:0;background:transparent;
            align-self:stretch;
        }
        .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab{
            position:relative;min-width:auto;min-height:48px;padding:0 4px;
            display:flex;align-items:center;justify-content:center;gap:6px;
            border:0;border-radius:0;background:transparent;
            color:var(--pm-text-muted);font-size:12px;font-weight:600
        }
        .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab:hover{background:transparent;color:var(--pm-text)}
        .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab.is-active{background:transparent;border:0;color:var(--pm-primary)}
        .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab.is-active:after{
            content:"";position:absolute;left:0;right:0;bottom:-1px;height:2px;border-radius:2px;background:var(--pm-primary)
        }
        .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab svg{width:16px;height:16px}
        .pm-messages-page .pm-msg-scope-tabs .pm-msg-tab-count{
            min-width:19px;height:19px;padding:0 5px;border:0;border-radius:10px;
            background:var(--pm-primary-soft);color:var(--pm-primary);font-size:9px;font-weight:700
        }

        /* Main three-pane messaging workspace. */
        .pm-messages-page .pm-msg-layout{
            flex:1;min-height:0;
            display:grid;
            grid-template-columns:minmax(252px,var(--pm-msg-nav-w)) minmax(0,1fr);
            overflow:hidden;
            border:1px solid var(--pm-border);
            border-radius:var(--pm-msg-radius);
            background:var(--pm-surface);
            box-shadow:var(--pm-shadow-sm)
        }
        .pm-messages-page.is-details-open .pm-msg-layout{
            grid-template-columns:minmax(252px,var(--pm-msg-nav-w)) minmax(460px,1fr) minmax(286px,var(--pm-msg-detail-w))
        }
        .pm-messages-page .pm-msg-nav,
        .pm-messages-page .pm-msg-workspace,
        .pm-messages-page .pm-msg-details{min-width:0;min-height:0;background:var(--pm-surface)}

        /* Conversation rail. */
        .pm-messages-page .pm-msg-nav{border-right:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-nav-head{padding:11px;border-bottom:0}
        .pm-messages-page .pm-msg-nav-search-row{display:grid;grid-template-columns:minmax(0,1fr) 38px;gap:7px;align-items:center}
        .pm-messages-page .pm-msg-search input{
            min-height:var(--pm-msg-control-h);height:var(--pm-msg-control-h);
            border-radius:var(--pm-msg-control-radius);background:var(--pm-surface);font-size:11px
        }
        .pm-messages-page .pm-msg-search input:focus{border-color:var(--pm-primary);box-shadow:0 0 0 2px var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-filter-menu{position:relative}
        .pm-messages-page .pm-msg-filter-menu>summary{
            list-style:none;width:38px;height:38px;display:grid;place-items:center;cursor:pointer;
            border:1px solid var(--pm-border);border-radius:var(--pm-msg-control-radius);background:var(--pm-surface);color:var(--pm-text-muted)
        }
        .pm-messages-page .pm-msg-filter-menu>summary::-webkit-details-marker{display:none}
        .pm-messages-page .pm-msg-filter-menu>summary:hover,
        .pm-messages-page .pm-msg-filter-menu[open]>summary{color:var(--pm-primary);border-color:var(--pm-primary);background:var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-filter-menu-panel{
            position:absolute;right:0;top:44px;z-index:55;width:170px;padding:5px;
            border:1px solid var(--pm-border);border-radius:var(--pm-msg-radius);background:var(--pm-surface);box-shadow:var(--pm-shadow-md)
        }
        .pm-messages-page .pm-msg-filter-menu-panel button{
            width:100%;min-height:32px;display:flex;align-items:center;gap:8px;padding:6px 8px;
            border:0;border-radius:5px;background:transparent;color:var(--pm-text);font:inherit;font-size:10.5px;text-align:left;cursor:pointer
        }
        .pm-messages-page .pm-msg-filter-menu-panel button:hover,
        .pm-messages-page .pm-msg-filter-menu-panel button.is-active{background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-filter-menu-panel button.is-active{color:var(--pm-primary);font-weight:650}
        .pm-messages-page .pm-msg-filter-menu-panel svg{width:14px;height:14px}
        .pm-messages-page .pm-msg-nav-summary{
            min-height:34px;padding:7px 11px;
            border-top:1px solid var(--pm-border);border-bottom:1px solid var(--pm-border);
            background:var(--pm-surface-soft)
        }
        .pm-messages-page .pm-msg-nav-summary strong{font-size:11px}
        .pm-messages-page .pm-msg-nav-summary span{font-size:9.5px}
        .pm-messages-page .pm-msg-nav-summary span[data-msg-filter-label]{margin-left:auto;color:var(--pm-primary)}
        .pm-messages-page .pm-msg-nav-scroll{padding:4px;scrollbar-gutter:stable}
        .pm-messages-page .pm-msg-list{gap:1px}
        .pm-messages-page .pm-msg-thread{
            min-height:62px;grid-template-columns:38px minmax(0,1fr) auto;gap:9px;
            padding:8px 9px;border-radius:6px;border-color:transparent
        }
        .pm-messages-page .pm-msg-thread:hover{background:var(--pm-surface-soft);border-color:transparent}
        .pm-messages-page .pm-msg-thread.is-active{background:var(--pm-primary-soft);border-color:transparent;box-shadow:inset 2px 0 0 var(--pm-primary)}
        .pm-messages-page .pm-msg-avatar{width:38px;height:38px;border-radius:50%;background:var(--pm-surface-soft);color:var(--pm-primary)}
        .pm-messages-page .pm-msg-thread-copy strong{font-size:11.5px;font-weight:650}
        .pm-messages-page .pm-msg-thread-copy small{font-size:10px;line-height:1.35}
        .pm-messages-page .pm-msg-thread-time{font-size:9px}
        .pm-messages-page .pm-msg-badge{min-width:18px;height:18px;font-size:9px}

        /* Conversation panel. */
        .pm-messages-page .pm-msg-workspace{display:flex;flex-direction:column}
        .pm-messages-page .pm-msg-chat-head{min-height:62px;padding:9px 12px;border-bottom:1px solid var(--pm-border);background:var(--pm-surface)}
        .pm-messages-page .pm-msg-mobile-back{display:none}
        .pm-messages-page .pm-msg-chat-title strong{font-size:13px;font-weight:650}
        .pm-messages-page .pm-msg-chat-title span{font-size:10px}
        .pm-messages-page .pm-msg-chat-tools{gap:5px}
        .pm-messages-page .pm-msg-chat-search{width:min(220px,22vw)}
        .pm-messages-page .pm-msg-icon-btn{width:34px;height:34px;border-radius:var(--pm-msg-control-radius)}
        .pm-messages-page .pm-msg-chat-tools .pm-btn{background:var(--pm-surface)}
        .pm-messages-page .pm-msg-source-open[hidden]{display:none}
        .pm-messages-page .pm-msg-pin-strip{
            margin:8px 12px 0;min-height:38px;display:flex;align-items:center;gap:8px;padding:7px 9px;
            border:1px solid var(--pm-border);border-radius:var(--pm-msg-control-radius);background:var(--pm-surface-soft);color:var(--pm-text)
        }
        .pm-messages-page .pm-msg-pin-strip[hidden]{display:none}
        .pm-messages-page .pm-msg-pin-strip>svg{width:14px;height:14px;color:var(--pm-primary);flex:0 0 auto}
        .pm-messages-page .pm-msg-pin-copy{min-width:0;flex:1;font-size:10px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .pm-messages-page .pm-msg-pin-copy strong{font-weight:650}
        .pm-messages-page .pm-msg-pin-strip button{min-height:26px;padding:3px 7px;font-size:9.5px}
        .pm-messages-page .pm-msg-message-list{
            padding:14px 16px 18px;gap:3px;background:var(--pm-surface);scrollbar-gutter:stable
        }
        .pm-messages-page .pm-msg-day-separator{display:flex;align-items:center;gap:10px;margin:10px 0 8px;color:var(--pm-text-muted);font-size:9.5px;font-weight:650}
        .pm-messages-page .pm-msg-day-separator:before,
        .pm-messages-page .pm-msg-day-separator:after{content:"";height:1px;flex:1;background:var(--pm-border)}
        .pm-messages-page .pm-msg-message-row{max-width:min(76%,700px);gap:7px;padding:3px 0;align-items:flex-start}
        .pm-messages-page .pm-msg-message-row.is-mine{align-self:flex-end}
        .pm-messages-page .pm-msg-bubble-avatar{width:28px;height:28px;border-radius:50%;margin-top:2px;background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-message-card{
            position:relative;padding:8px 10px;border:1px solid var(--pm-border);border-radius:8px;
            background:var(--pm-surface-soft);box-shadow:none
        }
        .pm-messages-page .pm-msg-message-row.is-mine .pm-msg-message-card{background:var(--pm-primary-soft);border-color:var(--pm-primary)}
        .pm-messages-page .pm-msg-message-meta{gap:6px;margin-bottom:4px}
        .pm-messages-page .pm-msg-message-meta strong{font-size:10.5px}
        .pm-messages-page .pm-msg-message-meta span{font-size:9px}
        .pm-messages-page .pm-msg-message-body{font-size:11.5px;line-height:1.5}
        .pm-messages-page .pm-msg-reply-ref{margin:-1px 0 6px;padding:6px 8px;border-left:2px solid var(--pm-primary);border-radius:4px;background:var(--pm-surface)}
        .pm-messages-page .pm-msg-context-card,
        .pm-messages-page .pm-msg-attachment{background:var(--pm-surface);border-radius:6px}
        .pm-messages-page .pm-msg-message-actions{min-height:26px;margin-top:6px;display:flex;align-items:center;gap:2px;flex-wrap:wrap;opacity:0;transition:opacity .12s ease}
        .pm-messages-page .pm-msg-message-row:hover .pm-msg-message-actions,
        .pm-messages-page .pm-msg-message-row:focus-within .pm-msg-message-actions{opacity:1}
        .pm-messages-page .pm-msg-message-row:not(:hover):not(:focus-within) .pm-msg-message-actions{pointer-events:none}
        .pm-messages-page .pm-msg-message-actions>button,
        .pm-messages-page .pm-msg-message-more>summary{
            min-height:26px;padding:4px 6px;border:0;border-radius:5px;background:transparent;
            color:var(--pm-text-muted);font:inherit;font-size:9.5px;cursor:pointer
        }
        .pm-messages-page .pm-msg-message-actions>button:hover,
        .pm-messages-page .pm-msg-message-more>summary:hover{background:var(--pm-surface);color:var(--pm-text)}
        .pm-messages-page .pm-msg-message-more{position:relative}
        .pm-messages-page .pm-msg-message-more>summary{list-style:none;display:grid;place-items:center;width:28px;padding:0}
        .pm-messages-page .pm-msg-message-more>summary svg{width:14px;height:14px}
        .pm-messages-page .pm-msg-message-more-menu{
            position:absolute;left:0;bottom:30px;z-index:50;width:190px;padding:5px;
            border:1px solid var(--pm-border);border-radius:7px;background:var(--pm-surface);box-shadow:var(--pm-shadow-md)
        }
        .pm-messages-page .is-mine .pm-msg-message-more-menu{left:auto;right:0}
        .pm-messages-page .pm-msg-message-more-menu button{
            width:100%;min-height:31px;padding:6px 8px;border:0;border-radius:5px;background:transparent;
            display:flex;align-items:center;justify-content:flex-start;color:var(--pm-text);font:inherit;font-size:10px;text-align:left;cursor:pointer
        }
        .pm-messages-page .pm-msg-message-more-menu button:hover{background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-message-more-menu button.is-danger{color:var(--pm-danger)}
        .pm-messages-page .pm-msg-action-separator{height:1px;margin:4px 2px;background:var(--pm-border)}

        /* Composer stays anchored; only the message history scrolls. */
        .pm-messages-page .pm-msg-reply-banner,
        .pm-messages-page .pm-msg-file-preview{margin-inline:11px}
        .pm-messages-page .pm-msg-composer-wrap{position:relative;margin-top:auto;border-top:1px solid var(--pm-border);background:var(--pm-surface)}
        .pm-messages-page .pm-msg-composer{
            grid-template-columns:minmax(0,1fr) auto;margin:8px 11px 10px;padding:0;
            border:1px solid var(--pm-border);border-radius:8px;background:var(--pm-surface);overflow:visible
        }
        .pm-messages-page .pm-msg-composer:focus-within{border-color:var(--pm-primary);box-shadow:0 0 0 2px var(--pm-primary-soft)}
        .pm-messages-page .pm-msg-composer textarea{
            grid-column:1/-1;min-height:54px;max-height:112px;padding:10px 11px 6px;
            border:0;outline:0;background:transparent;resize:none;font-size:11.5px;box-shadow:none
        }
        .pm-messages-page .pm-msg-composer textarea:focus{border:0;box-shadow:none}
        .pm-messages-page .pm-msg-composer-tools{display:flex;align-items:center;gap:2px;padding:4px 6px 6px}
        .pm-messages-page .pm-msg-composer-tools .pm-btn{min-height:29px;height:29px;padding:0 7px;border:0;background:transparent;color:var(--pm-text-muted);font-size:9.5px}
        .pm-messages-page .pm-msg-composer-tools .pm-btn:hover{background:var(--pm-surface-soft);color:var(--pm-text)}
        .pm-messages-page .pm-msg-composer-tools svg{width:14px;height:14px}
        .pm-messages-page .pm-msg-composer-send{display:flex;align-items:flex-end;gap:4px;padding:4px 6px 6px}
        .pm-messages-page .pm-msg-composer-send .pm-btn-primary{width:34px;height:32px}
        .pm-messages-page .pm-msg-emoji-menu{
            position:absolute;left:94px;bottom:48px;z-index:52;display:flex;gap:3px;padding:5px;
            border:1px solid var(--pm-border);border-radius:7px;background:var(--pm-surface);box-shadow:var(--pm-shadow-md)
        }
        .pm-messages-page .pm-msg-emoji-menu[hidden]{display:none}
        .pm-messages-page .pm-msg-emoji-menu button{width:30px;height:30px;border:0;border-radius:5px;background:transparent;font-size:16px;cursor:pointer}
        .pm-messages-page .pm-msg-emoji-menu button:hover{background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-mention-menu{bottom:49px;left:8px;right:auto;width:min(360px,calc(100% - 16px))}

        /* Context/details sheet. */
        .pm-messages-page .pm-msg-details{display:none;border-left:1px solid var(--pm-border);flex-direction:column}
        .pm-messages-page.is-details-open .pm-msg-details{display:flex}
        .pm-messages-page .pm-msg-details-head{min-height:62px;height:auto;padding:9px 11px;border-bottom:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-details-head strong{font-size:12px}
        .pm-messages-page .pm-msg-details-scroll{padding:0;scrollbar-gutter:stable}
        .pm-messages-page .pm-msg-detail-identity{padding:14px 12px;grid-template-columns:48px minmax(0,1fr);border-bottom:1px solid var(--pm-border)}
        .pm-messages-page .pm-msg-detail-identity .pm-msg-avatar{width:48px;height:48px}
        .pm-messages-page .pm-msg-detail-section{padding:11px 12px}
        .pm-messages-page .pm-msg-detail-section-head strong{font-size:10.5px}
        .pm-messages-page .pm-msg-detail-list{gap:5px}
        .pm-messages-page .pm-msg-detail-item{padding:7px;background:transparent}
        .pm-messages-page .pm-msg-detail-item:hover{background:var(--pm-surface-soft)}
        .pm-messages-page .pm-msg-source-actions{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:6px}
        .pm-messages-page .pm-msg-source-actions .pm-btn{min-width:0;justify-content:center;font-size:9.5px}
        .pm-messages-page .pm-msg-source-actions .pm-btn:only-child{grid-column:1/-1}

        .pm-messages-page .pm-msg-skeleton{display:grid;gap:7px;padding:9px}
        .pm-messages-page .pm-msg-skeleton span{display:block;height:10px;border-radius:5px;background:var(--pm-surface-soft);animation:pmMsgPulse 1.25s ease-in-out infinite alternate}
        .pm-messages-page .pm-msg-skeleton span:nth-child(2){width:76%}
        .pm-messages-page .pm-msg-skeleton span:nth-child(3){width:52%}
        @keyframes pmMsgPulse{from{opacity:.48}to{opacity:1}}

        /* Standard desktop/laptop: details becomes a non-destructive drawer so chat keeps priority. */
        @media(max-width:1499px){
            .pm-messages-page{--pm-msg-nav-w:278px;height:calc(100dvh - 140px)}
            .pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:minmax(246px,var(--pm-msg-nav-w)) minmax(0,1fr)}
            .pm-messages-page .pm-msg-details{
                position:absolute;z-index:40;top:0;right:0;bottom:0;width:min(320px,36vw);
                border-left:1px solid var(--pm-border);box-shadow:var(--pm-shadow-md)
            }
            .pm-messages-page .pm-msg-message-row{max-width:min(82%,680px)}
        }

        /* Smaller laptops and landscape tablets. */
        @media(max-width:1180px){
            .pm-messages-page{--pm-msg-nav-w:260px}
            .pm-messages-page .pm-msg-layout,
            .pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:minmax(232px,var(--pm-msg-nav-w)) minmax(0,1fr)}
            .pm-messages-page .pm-msg-chat-search{display:none}
            .pm-messages-page .pm-msg-message-row{max-width:88%}
            .pm-messages-page .pm-msg-scope-tabs{gap:20px}
            .pm-messages-page .pm-msg-details{width:min(320px,42vw)}
        }

        /* At the shell's tablet breakpoint the global sidebar is already a drawer. */
        @media(max-width:980px){
            .pm-messages-page{height:calc(100dvh - 104px);min-height:500px;--pm-msg-nav-w:270px}
            .pm-messages-page .pm-msg-command-row{min-height:46px}
            .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab{min-height:46px}
            .pm-messages-page .pm-msg-layout,
            .pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:minmax(238px,var(--pm-msg-nav-w)) minmax(0,1fr)}
            .pm-messages-page .pm-msg-details{width:min(340px,54vw)}
            .pm-messages-page .pm-msg-unread-summary{display:none}
        }

        /* Mobile: conversations and chat become separate full-width views. */
        @media(max-width:760px){
            .pm-messages-page{height:calc(100dvh - 96px);min-height:0;gap:8px;overflow:hidden}
            .pm-messages-page .pm-msg-command-row{
                min-height:auto;display:grid;grid-template-columns:minmax(0,1fr) auto;grid-template-areas:'title actions' 'tabs tabs';gap:6px 8px;
                padding-bottom:0;border-bottom:0
            }
            .pm-messages-page .pm-msg-mobile-title{display:block;grid-area:title;font-size:19px}
            .pm-messages-page .pm-msg-head-actions{grid-area:actions}
            .pm-messages-page .pm-msg-scope-tabs{grid-area:tabs;width:100%;gap:0;border-bottom:1px solid var(--pm-border)}
            .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab{flex:1;min-height:40px;padding-inline:6px;font-size:11px}
            .pm-messages-page .pm-msg-layout,
            .pm-messages-page.is-details-open .pm-msg-layout{grid-template-columns:1fr;border-radius:var(--pm-msg-radius)}
            .pm-messages-page .pm-msg-nav{border-right:0}
            .pm-messages-page.is-chat-open .pm-msg-nav{display:none}
            .pm-messages-page:not(.is-chat-open) .pm-msg-workspace{display:none}
            .pm-messages-page .pm-msg-mobile-back{display:inline-grid}
            .pm-messages-page .pm-msg-chat-head{min-height:56px;padding:8px}
            .pm-messages-page .pm-msg-chat-tools{gap:3px}
            .pm-messages-page .pm-msg-chat-tools .pm-btn{width:32px;height:32px}
            .pm-messages-page .pm-msg-message-list{padding:10px 8px 12px}
            .pm-messages-page .pm-msg-message-row{max-width:96%}
            .pm-messages-page .pm-msg-details{position:absolute;inset:0;width:100%;z-index:70;border-left:0;border-radius:var(--pm-msg-radius);box-shadow:none}
            .pm-messages-page .pm-msg-composer{margin:7px 8px 8px}
            .pm-messages-page .pm-msg-composer-tools .pm-btn span{display:none}
            .pm-messages-page .pm-msg-composer-tools .pm-btn{width:30px;padding:0}
            .pm-messages-page .pm-msg-reply-banner,
            .pm-messages-page .pm-msg-file-preview{margin-inline:8px}
        }

        @media(max-width:520px){
            .pm-messages-page{height:calc(100dvh - 92px)}
            .pm-messages-page .pm-msg-head-actions .pm-msg-unread-summary{display:none}
            .pm-messages-page .pm-msg-head-actions .pm-btn-primary span{display:none}
            .pm-messages-page .pm-msg-head-actions .pm-btn-primary{width:36px;padding:0}
            .pm-messages-page .pm-msg-scope-tabs .pm-msg-tab-count{display:none}
            .pm-messages-page .pm-msg-thread{min-height:58px;padding:7px 8px}
            .pm-messages-page .pm-msg-thread-copy small{font-size:9.5px}
            .pm-messages-page .pm-msg-bubble-avatar{width:26px;height:26px;font-size:9px}
            .pm-messages-page .pm-msg-message-row{max-width:98%;gap:5px}
            .pm-messages-page .pm-msg-message-card{padding:7px 8px}
            .pm-messages-page .pm-msg-message-body{font-size:11px}
            .pm-messages-page .pm-msg-message-actions{opacity:1;pointer-events:auto!important}
            .pm-messages-page .pm-msg-message-actions>button{font-size:9px}
            .pm-messages-page .pm-msg-emoji-menu{left:8px;max-width:calc(100% - 16px)}
        }

        @media(max-width:420px){
            .pm-messages-page{height:calc(100dvh - 88px);gap:6px}
            .pm-messages-page .pm-msg-mobile-title{font-size:18px}
            .pm-messages-page .pm-msg-head-menu>summary,
            .pm-messages-page .pm-msg-head-actions .pm-btn-primary{width:34px;height:34px;min-height:34px}
            .pm-messages-page .pm-msg-scope-tabs .pm-msg-type-tab{font-size:10.5px;gap:4px}
            .pm-messages-page .pm-msg-nav-head{padding:8px}
            .pm-messages-page .pm-msg-nav-search-row{grid-template-columns:minmax(0,1fr) 36px;gap:5px}
            .pm-messages-page .pm-msg-filter-menu>summary{width:36px;height:36px}
            .pm-messages-page .pm-msg-search input{height:36px;min-height:36px}
            .pm-messages-page .pm-msg-thread{grid-template-columns:34px minmax(0,1fr) auto;gap:7px}
            .pm-messages-page .pm-msg-avatar{width:34px;height:34px}
            .pm-messages-page .pm-msg-chat-title span{display:none}
            .pm-messages-page .pm-msg-chat-tools [data-msg-thread-refresh]{display:none}
            .pm-messages-page .pm-msg-message-list{padding:8px 6px 10px}
            .pm-messages-page .pm-msg-composer textarea{min-height:48px;padding:8px 9px 5px}
            .pm-messages-page .pm-msg-composer-tools{padding:3px 4px 5px}
            .pm-messages-page .pm-msg-composer-send{padding:3px 4px 5px}
        }

        /* The `100dvh - Npx` heights above are fallbacks for browsers without :has().
           Every breakpoint guesses a different offset for the topbar plus .pm-main
           padding, and each guess overrode the correct rule earlier in this file purely
           by source order — so the page ran taller than the space it was given while
           .pm-main was pinned to overflow:hidden. The excess was the bottom of the
           composer, clipped away with no way to scroll to it. Re-assert the measured
           sizing last so it wins over the fallbacks at every width. */
        @supports selector(.pm-main:has(.pm-messages-page)){
            .pm-messages-page{height:100%;min-height:0}
        }
    </style>

    <div class="pm-msg-command-row">
        <h1 class="pm-msg-mobile-title">Messages</h1>
        <div class="pm-msg-scope-tabs pm-msg-type-tabs" role="tablist" aria-label="Message types">
            <button class="pm-msg-type-tab is-active" type="button" role="tab" aria-selected="true" data-msg-tab="direct"><i data-lucide="user-round"></i><span>DMs</span><span class="pm-msg-tab-count" data-msg-tab-count="direct">0</span></button>
            <button class="pm-msg-type-tab" type="button" role="tab" aria-selected="false" data-msg-tab="team"><i data-lucide="users-round"></i><span>Teams</span><span class="pm-msg-tab-count" data-msg-tab-count="team">0</span></button>
            <button class="pm-msg-type-tab" type="button" role="tab" aria-selected="false" data-msg-tab="project"><i data-lucide="folder-kanban"></i><span>Projects</span><span class="pm-msg-tab-count" data-msg-tab-count="project">0</span></button>
        </div>
        <div class="pm-actions pm-msg-head-actions">
            <span class="pm-msg-unread-summary"><i data-lucide="mail"></i> <strong data-msg-unread>0</strong> unread</span>
            <button class="pm-btn pm-btn-primary" type="button" data-msg-new-direct><i data-lucide="square-pen"></i><span>New Message</span></button>
            <details class="pm-msg-head-menu">
                <summary aria-label="Message utilities" title="Message utilities"><i data-lucide="ellipsis"></i></summary>
                <div class="pm-msg-head-menu-panel">
                    <button type="button" data-msg-saved-open><i data-lucide="bookmark"></i><span>Saved Messages</span></button>
                    <button type="button" data-msg-reminders-open><i data-lucide="alarm-clock"></i><span>Follow-ups</span></button>
                    <button type="button" data-msg-scheduled-open><i data-lucide="clock-3"></i><span>Scheduled Messages</span></button>
                    <div class="pm-msg-head-menu-sep"></div>
                    <button type="button" data-msg-refresh><i data-lucide="refresh-cw"></i><span>Refresh Messages</span></button>
                </div>
            </details>
        </div>
    </div>

    <div class="pm-msg-layout">
        <aside class="pm-msg-nav">
            <div class="pm-msg-nav-head">
                <div class="pm-msg-nav-search-row">
                    <label class="pm-msg-search">
                        <i data-lucide="search"></i>
                        <input type="search" data-msg-sidebar-search placeholder="Search direct messages" autocomplete="off">
                    </label>
                    <details class="pm-msg-filter-menu">
                        <summary title="Filter conversations" aria-label="Filter conversations"><i data-lucide="list-filter"></i></summary>
                        <div class="pm-msg-filter-menu-panel">
                            <button type="button" data-msg-sidebar-filter="all" class="is-active"><i data-lucide="messages-square"></i><span>All conversations</span></button>
                            <button type="button" data-msg-sidebar-filter="unread"><i data-lucide="mail"></i><span>Unread only</span></button>
                        </div>
                    </details>
                </div>
            </div>
            <div class="pm-msg-nav-summary"><strong data-msg-list-label>Direct Messages</strong><span data-msg-list-count>0 conversations</span><span data-msg-filter-label hidden>Unread</span></div>
            <div class="pm-msg-nav-scroll">
                <div class="pm-msg-list" data-msg-conversation-list><div class="pm-msg-skeleton"><span></span><span></span><span></span></div></div>
            </div>
        </aside>

        <main class="pm-msg-workspace">
            <div class="pm-msg-empty-state" data-msg-empty-state>
                <div>
                    <span class="pm-msg-empty-icon"><i data-lucide="messages-square"></i></span>
                    <strong data-msg-empty-title>Select a direct message</strong>
                    <p data-msg-empty-copy>Choose a conversation from the left or start a new message.</p>
                </div>
            </div>

            <div class="pm-msg-chat" data-msg-chat hidden>
                <header class="pm-msg-chat-head">
                    <button class="pm-btn pm-msg-mobile-back pm-msg-icon-btn" type="button" data-msg-mobile-back aria-label="Back to conversations"><i data-lucide="arrow-left"></i></button>
                    <span class="pm-msg-avatar" data-msg-chat-avatar>M</span>
                    <div class="pm-msg-chat-title">
                        <strong data-msg-chat-title>Conversation</strong>
                        <span data-msg-chat-subtitle>PMS Messages</span>
                    </div>
                    <div class="pm-msg-chat-tools">
                        <label class="pm-msg-search pm-msg-chat-search">
                            <i data-lucide="search"></i>
                            <input type="search" data-msg-thread-search placeholder="Search this conversation" autocomplete="off">
                        </label>
                        <button class="pm-btn pm-msg-icon-btn pm-msg-source-open" type="button" data-msg-source-open hidden title="Open source workspace" aria-label="Open source workspace"><i data-lucide="external-link"></i></button>
                        <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-thread-refresh title="Refresh conversation" aria-label="Refresh conversation"><i data-lucide="rotate-cw"></i></button>
                        <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-details-toggle title="Conversation details" aria-label="Conversation details" aria-expanded="false"><i data-lucide="panel-right-open"></i></button>
                    </div>
                </header>

                <div class="pm-msg-pin-strip" data-msg-pin-strip hidden>
                    <i data-lucide="pin"></i>
                    <span class="pm-msg-pin-copy" data-msg-pin-copy></span>
                    <button class="pm-btn" type="button" data-msg-pin-view>View</button>
                </div>

                <div class="pm-msg-message-list" data-msg-message-list><div class="pm-msg-loading">Open a conversation to load messages.</div></div>

                <div class="pm-msg-reply-banner" data-msg-reply-banner hidden>
                    <i data-lucide="reply"></i>
                    <div class="pm-msg-reply-banner-copy"><strong data-msg-reply-name>Replying</strong><span data-msg-reply-preview></span></div>
                    <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-reply-clear aria-label="Cancel reply"><i data-lucide="x"></i></button>
                </div>

                <div class="pm-msg-file-preview" data-msg-file-preview hidden></div>

                <div class="pm-msg-composer-wrap">
                    <form class="pm-msg-composer" data-msg-composer>
                        <input type="file" data-msg-files multiple hidden accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.txt,.md">
                        <textarea data-msg-input maxlength="5000" rows="1" placeholder="Type a message…"></textarea>
                        <div class="pm-msg-composer-tools">
                            <button class="pm-btn" type="button" data-msg-attach title="Attach files"><i data-lucide="paperclip"></i><span>Attach</span></button>
                            <button class="pm-btn" type="button" data-msg-insert-mention title="Mention someone"><i data-lucide="at-sign"></i><span>Mention</span></button>
                            <button class="pm-btn" type="button" data-msg-emoji-toggle title="Insert emoji"><i data-lucide="smile"></i><span>Emoji</span></button>
                            <button class="pm-btn" type="button" data-msg-schedule-open title="Schedule message"><i data-lucide="clock-3"></i><span>Schedule</span></button>
                        </div>
                        <div class="pm-msg-composer-send">
                            <button class="pm-btn pm-btn-primary pm-msg-icon-btn" type="submit" data-msg-send aria-label="Send message"><i data-lucide="send"></i></button>
                        </div>
                        <div class="pm-msg-emoji-menu" data-msg-emoji-menu hidden>
                            <button type="button" data-msg-insert-emoji="👍">👍</button><button type="button" data-msg-insert-emoji="✅">✅</button><button type="button" data-msg-insert-emoji="👀">👀</button><button type="button" data-msg-insert-emoji="🎉">🎉</button><button type="button" data-msg-insert-emoji="❤️">❤️</button>
                        </div>
                        <div class="pm-msg-mention-menu" data-msg-mention-menu hidden></div>
                    </form>
                </div>
                <div class="pm-msg-readonly" data-msg-readonly hidden>You can read this conversation, but your current PMS permissions do not allow sending messages.</div>
            </div>
        </main>

        <aside class="pm-msg-details" data-msg-details aria-hidden="true">
            <div class="pm-msg-details-head"><strong data-msg-details-title>Conversation Details</strong><button class="pm-btn pm-msg-icon-btn" type="button" data-msg-details-close aria-label="Close details"><i data-lucide="x"></i></button></div>
            <div class="pm-msg-details-scroll" data-msg-details-content><div class="pm-msg-detail-empty">Open a conversation to see members, shared files and linked PMS items.</div></div>
        </aside>
    </div>

    <div class="pm-msg-modal-backdrop" data-msg-direct-modal hidden>
        <div class="pm-msg-modal" role="dialog" aria-modal="true" aria-label="New direct message">
            <div class="pm-msg-modal-head">
                <strong>New Direct Message</strong>
                <button class="pm-btn" type="button" data-msg-direct-close aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <label class="pm-msg-search">
                    <i data-lucide="search"></i>
                    <input type="search" data-msg-user-search placeholder="Search PMS users by name or email" autocomplete="off">
                </label>
                <div class="pm-msg-user-results" data-msg-user-results><div class="pm-msg-empty-list">Search for a PMS user.</div></div>
            </div>
        </div>
    </div>

    <div class="pm-msg-modal-backdrop" data-msg-saved-modal hidden>
        <div class="pm-msg-modal" role="dialog" aria-modal="true" aria-label="Saved messages">
            <div class="pm-msg-modal-head">
                <strong>Saved Messages</strong>
                <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-saved-close aria-label="Close saved messages"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <div class="pm-msg-detail-empty">Saved messages are private to you. Open one to jump back to its original conversation.</div>
                <div class="pm-msg-saved-results" data-msg-saved-results><div class="pm-msg-empty-list">Loading saved messages…</div></div>
            </div>
        </div>
    </div>

    <div class="pm-msg-modal-backdrop" data-msg-reminders-modal hidden>
        <div class="pm-msg-modal" role="dialog" aria-modal="true" aria-label="Message follow-ups">
            <div class="pm-msg-modal-head">
                <strong>Follow-ups</strong>
                <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-reminders-close aria-label="Close follow-ups"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <div class="pm-msg-detail-empty">Personal reminders tied to exact messages. When due, the PMS notification opens the original conversation and message.</div>
                <div class="pm-msg-utility-results" data-msg-reminders-results><div class="pm-msg-empty-list">Loading follow-ups…</div></div>
            </div>
        </div>
    </div>

    <div class="pm-msg-modal-backdrop" data-msg-reminder-set-modal hidden>
        <div class="pm-msg-modal" role="dialog" aria-modal="true" aria-label="Set message follow-up">
            <div class="pm-msg-modal-head">
                <strong>Remind Me</strong>
                <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-reminder-set-close aria-label="Close reminder"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <form class="pm-msg-schedule-form" data-msg-reminder-form>
                    <div class="pm-msg-schedule-copy"><strong data-msg-reminder-title>Message follow-up</strong><span data-msg-reminder-preview>Choose when PMS should remind you about this message.</span></div>
                    <div class="pm-msg-quick-times">
                        <button class="pm-btn" type="button" data-msg-reminder-quick="60">In 1 hour</button>
                        <button class="pm-btn" type="button" data-msg-reminder-quick="240">In 4 hours</button>
                        <button class="pm-btn" type="button" data-msg-reminder-tomorrow>Tomorrow 9:00</button>
                    </div>
                    <div class="pm-msg-form-grid">
                        <div class="pm-field"><label>Reminder time</label><input type="datetime-local" data-msg-reminder-at required></div>
                        <div class="pm-field"><label>Timezone</label><input type="text" data-msg-reminder-timezone readonly></div>
                    </div>
                    <div class="pm-drawer-actions">
                        <button class="pm-btn" type="button" data-msg-reminder-set-close>Cancel</button>
                        <button class="pm-btn pm-btn-primary" type="submit">Set Reminder</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="pm-msg-modal-backdrop" data-msg-scheduled-modal hidden>
        <div class="pm-msg-modal" role="dialog" aria-modal="true" aria-label="Scheduled messages">
            <div class="pm-msg-modal-head">
                <strong>Scheduled Messages</strong>
                <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-scheduled-close aria-label="Close scheduled messages"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <div class="pm-msg-detail-empty">Messages are delivered by the PMS server worker at the requested time. Mentions, unread counts and notifications are created only when delivery actually occurs.</div>
                <div class="pm-msg-utility-results" data-msg-scheduled-results><div class="pm-msg-empty-list">Loading scheduled messages…</div></div>
            </div>
        </div>
    </div>

    <div class="pm-msg-modal-backdrop" data-msg-schedule-compose-modal hidden>
        <div class="pm-msg-modal" role="dialog" aria-modal="true" aria-label="Schedule message">
            <div class="pm-msg-modal-head">
                <strong data-msg-schedule-title>Schedule Message</strong>
                <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-schedule-close aria-label="Close schedule message"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <form class="pm-msg-schedule-form" data-msg-schedule-form>
                    <div class="pm-field"><label>Message</label><textarea rows="4" maxlength="5000" data-msg-schedule-body required></textarea></div>
                    <div class="pm-msg-form-grid">
                        <div class="pm-field"><label>Deliver at</label><input type="datetime-local" data-msg-schedule-at required></div>
                        <div class="pm-field"><label>Timezone</label><input type="text" data-msg-schedule-timezone readonly></div>
                    </div>
                    <div class="pm-msg-worker-note"><i data-lucide="server-cog"></i><span>Scheduled delivery is server-side. Attachments are not scheduled in this phase; send attachments immediately or add them after delivery.</span></div>
                    <div class="pm-drawer-actions">
                        <button class="pm-btn" type="button" data-msg-schedule-close>Cancel</button>
                        <button class="pm-btn pm-btn-primary" type="submit" data-msg-schedule-save>Schedule</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


    <div class="pm-msg-modal-backdrop" data-msg-confirm-modal hidden>
        <div class="pm-msg-modal pm-msg-alert-dialog" role="alertdialog" aria-modal="true" aria-labelledby="pmMsgConfirmTitle" aria-describedby="pmMsgConfirmCopy">
            <div class="pm-msg-modal-head">
                <strong id="pmMsgConfirmTitle" data-msg-confirm-title>Confirm action</strong>
                <button class="pm-btn pm-msg-icon-btn" type="button" data-msg-confirm-cancel aria-label="Close"><i data-lucide="x"></i></button>
            </div>
            <div class="pm-msg-modal-body">
                <div class="pm-msg-alert-copy">
                    <p id="pmMsgConfirmCopy" data-msg-confirm-copy>This action requires confirmation.</p>
                </div>
                <div class="pm-drawer-actions">
                    <button class="pm-btn" type="button" data-msg-confirm-cancel>Cancel</button>
                    <button class="pm-btn pm-btn-primary" type="button" data-msg-confirm-accept>Continue</button>
                </div>
            </div>
        </div>
    </div>

    <script>
    (function(){
        'use strict';
        var root=document.querySelector('.pm-messages-page');
        if(!root||root.dataset.ready==='1')return;
        root.dataset.ready='1';
        var PM=window.ProjectManagement||{};
        if(typeof PM.apiGet!=='function'||typeof PM.apiPost!=='function')return;
        var ctx=window.ProjectManagementContext||{};
        var state={direct:[],teams:[],projects:[],counts:{},currentUser:{},canSend:false,activeThread:null,activeThreadId:0,threadLoadGeneration:0,activeTab:'direct',detailsOpen:false,detailsTouched:false,replyTo:null,files:[],sidebarQuery:'',sidebarFilter:'all',threadQuery:'',userSearchTimer:null,threadSearchTimer:null,reminderMap:{},reminderMessageId:0,scheduledEditingId:0,scheduledEditingRow:null,confirmAction:null,pollTimer:null,pollBusy:false,destroyed:false,sending:false,pendingAttachments:null,filesFailed:false};
        function q(s){return root.querySelector(s)}
        function qa(s){return Array.prototype.slice.call(root.querySelectorAll(s))}
        function esc(v){return String(v==null?'':v).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;')}
        function initials(name){var p=String(name||'').trim().split(/\s+/).filter(Boolean);return ((p[0]?p[0][0]:'U')+(p.length>1?p[p.length-1][0]:'')).toUpperCase().slice(0,2)}
        function toast(title,message,tone){if(PM.showToast)PM.showToast(title,message,tone)}
        function authUrl(path){var base=String(ctx.apiBaseUrl||ctx.baseUrl||'').replace(/\/$/,'');var url=base+'/'+String(path||'').replace(/^\//,'');if(ctx.authQuery)url+=(url.indexOf('?')<0?'?':'&')+ctx.authQuery;return url}
        function projectWorkspaceUrl(projectId,panel){
            var base=String(ctx.baseUrl||ctx.apiBaseUrl||'').replace(/\/$/,'');
            var url=base+'/projects/view/'+encodeURIComponent(projectId||'');
            var parts=[];
            if(ctx.authQuery)parts.push(ctx.authQuery);
            if(panel)parts.push('pm_project_panel='+encodeURIComponent(panel));
            if(parts.length)url+='?'+parts.join('&');
            return url;
        }
        function teamWorkspaceUrl(teamId,tab){
            var url=new URL(window.location.href);
            ['pm_team_id','pm_project_id','pm_message_scope','pm_message_thread_id','pm_message_id'].forEach(function(key){url.searchParams.delete(key)});
            url.searchParams.set('pm_team_workspace_id',String(teamId||''));
            if(tab&&tab!=='overview')url.searchParams.set('pm_team_tab',tab);else url.searchParams.delete('pm_team_tab');
            url.hash='teams';
            return url.toString();
        }
        function openSourceWorkspace(type,id,panel){
            id=Number(id||0);if(!id)return;
            if(type==='team'){window.location.href=teamWorkspaceUrl(id,panel||'overview');return}
            if(type==='project'){window.location.href=projectWorkspaceUrl(id,panel||'overview')}
        }
        function openConfirm(options){
            options=options||{};
            return new Promise(function(resolve){
                state.confirmAction=resolve;
                var modal=q('[data-msg-confirm-modal]');
                q('[data-msg-confirm-title]').textContent=options.title||'Confirm action';
                q('[data-msg-confirm-copy]').textContent=options.message||'Are you sure?';
                var accept=q('[data-msg-confirm-accept]');
                accept.textContent=options.confirmLabel||'Continue';
                accept.classList.toggle('pm-btn-danger',options.tone==='danger');
                modal.hidden=false;
                if(PM.initLucide)PM.initLucide();
                window.setTimeout(function(){accept.focus()},0);
            });
        }
        function closeConfirm(result){
            var modal=q('[data-msg-confirm-modal]');
            if(modal)modal.hidden=true;
            var resolve=state.confirmAction;
            state.confirmAction=null;
            if(typeof resolve==='function')resolve(!!result);
        }
        function closePopupMenus(){
            qa('.pm-msg-head-menu[open],.pm-msg-message-more[open]').forEach(function(node){node.removeAttribute('open')});
        }
        function fmtTime(value){if(!value)return '';var d=new Date(String(value).replace(' ','T'));if(isNaN(d.getTime()))return String(value);var now=new Date();var same=d.toDateString()===now.toDateString();return same?d.toLocaleTimeString([],{hour:'2-digit',minute:'2-digit'}):d.toLocaleDateString([],{day:'2-digit',month:'short'})}
        function browserTimezone(){try{return Intl.DateTimeFormat().resolvedOptions().timeZone||'UTC'}catch(e){return 'UTC'}}
        function utcDate(value){if(!value)return null;var raw=String(value).trim(),iso=raw.indexOf('T')>=0?raw:raw.replace(' ','T');if(!/[zZ]|[+-]\d\d:?\d\d$/.test(iso))iso+='Z';var d=new Date(iso);return isNaN(d.getTime())?null:d}
        function fmtDateTimeUtc(value){var d=utcDate(value);return d?d.toLocaleString([],{day:'2-digit',month:'short',year:'numeric',hour:'2-digit',minute:'2-digit'}):String(value||'')}
        function localInputValue(date){date=date instanceof Date?date:new Date(date);if(isNaN(date.getTime()))return '';function pad(n){return String(n).padStart(2,'0')}return date.getFullYear()+'-'+pad(date.getMonth()+1)+'-'+pad(date.getDate())+'T'+pad(date.getHours())+':'+pad(date.getMinutes())}
        function futureLocal(minutes){return localInputValue(new Date(Date.now()+Number(minutes||60)*60000))}
        function tomorrowNine(){var d=new Date();d.setDate(d.getDate()+1);d.setHours(9,0,0,0);return localInputValue(d)}
        function bytes(n){n=Number(n||0);if(n<1024)return n+' B';if(n<1024*1024)return (n/1024).toFixed(1)+' KB';return (n/(1024*1024)).toFixed(1)+' MB'}
        function renderRichBody(text){text=String(text||'');var re=/@\[([^\]]+)\]\((user|team):(\d+)\)/g,out='',last=0,m;while((m=re.exec(text))){out+=esc(text.slice(last,m.index));out+='<span class="pm-msg-mention" data-mention-type="'+esc(m[2])+'" data-mention-id="'+esc(m[3])+'">@'+esc(m[1])+'</span>';last=re.lastIndex}out+=esc(text.slice(last));return out}
        function previewText(text){return String(text||'').replace(/@\[([^\]]+)\]\((?:user|team):\d+\)/g,'@$1').replace(/\s+/g,' ').trim()}
        function sectionFilter(row){if(state.sidebarFilter==='unread'&&Number(row.unread_count||0)<=0)return false;var needle=state.sidebarQuery.toLowerCase();if(!needle)return true;return [row.title,row.subtitle,row.code,row.last_message_preview].join(' ').toLowerCase().indexOf(needle)>=0}
        function rowsForTab(type){return type==='team'?state.teams:(type==='project'?state.projects:state.direct)}
        function tabLabel(type){return type==='team'?'Team Channels':(type==='project'?'Project Channels':'Direct Messages')}
        function tabEmpty(type){return type==='team'?'You are not in any active PMS Team channels.':(type==='project'?'No accessible Project channels.':'No direct conversations yet. Start a new message to an ERP-backed PMS user.')}
        function tabPrompt(type){return type==='team'?['Select a Team channel','Choose a Team channel from the left to collaborate with its members.']:(type==='project'?['Select a Project channel','Choose an accessible Project channel to keep project discussion connected to delivery context.']:['Select a direct message','Choose a conversation from the left or start a new message.'])}
        function persistScope(type){if(typeof URL==='undefined'||!window.history||!window.history.replaceState)return;var url=new URL(window.location.href);if(type&&type!=='direct')url.searchParams.set('pm_message_scope',type);else url.searchParams.delete('pm_message_scope');window.history.replaceState({},'',url.pathname+(url.searchParams.toString()?'?'+url.searchParams.toString():'')+(url.hash||'#messages'))}
        function syncConversationPane(){var match=state.activeThread&&String(state.activeThread.thread_type||'direct')===state.activeTab;if(match){q('[data-msg-empty-state]').hidden=true;q('[data-msg-chat]').hidden=false}else{q('[data-msg-chat]').hidden=true;q('[data-msg-empty-state]').hidden=false;var prompt=tabPrompt(state.activeTab);q('[data-msg-empty-title]').textContent=prompt[0];q('[data-msg-empty-copy]').textContent=prompt[1]}}
        function setActiveTab(type,persist){type=['direct','team','project'].indexOf(type)>=0?type:'direct';state.activeTab=type;state.sidebarQuery='';state.sidebarFilter='all';var search=q('[data-msg-sidebar-search]');if(search){search.value='';search.placeholder=type==='team'?'Search Team channels':(type==='project'?'Search Project channels':'Search direct messages')}qa('[data-msg-sidebar-filter]').forEach(function(b){b.classList.toggle('is-active',b.getAttribute('data-msg-sidebar-filter')==='all')});var fl=q('[data-msg-filter-label]');if(fl)fl.hidden=true;if(state.activeThread&&String(state.activeThread.thread_type||'direct')!==type&&state.detailsOpen)setDetails(false);renderSidebar();syncConversationPane();if(persist!==false)persistScope(type)}
        function threadButton(row,type){var title=row.title||'Conversation',base=row.last_message_preview||row.subtitle||(type==='team'?'Team channel':type==='project'?'Project channel':'Direct message'),sub=(row.code?row.code+' · ':'')+base;var active=state.activeTab===type&&String(state.activeThreadId||'')===String(row.thread_id||row.id||'');var unread=Number(row.unread_count||0),source=row.source_id||0,thread=row.thread_id||row.id||0,time=fmtTime(row.last_message_at);return '<button class="pm-msg-thread '+(active?'is-active':'')+'" type="button" data-msg-open-type="'+esc(type)+'" data-msg-thread-id="'+esc(thread)+'" data-msg-source-id="'+esc(source)+'"><span class="pm-msg-avatar '+esc(type)+'">'+(type==='direct'?esc(initials(title)):'<i data-lucide="'+(type==='team'?'users-round':'folder-kanban')+'"></i>')+'</span><span class="pm-msg-thread-copy"><strong>'+esc(title)+'</strong><small>'+esc(sub||'No messages yet')+'</small></span><span class="pm-msg-thread-meta">'+(time?'<span class="pm-msg-thread-time">'+esc(time)+'</span>':'')+(unread?'<span class="pm-msg-badge">'+(unread>99?'99+':unread)+'</span>':'')+'</span></button>'}
        function renderSidebar(){var types=['direct','team','project'];types.forEach(function(type){var node=q('[data-msg-tab-count="'+type+'"]');if(node)node.textContent=rowsForTab(type).length});qa('[data-msg-tab]').forEach(function(button){var active=button.getAttribute('data-msg-tab')===state.activeTab;button.classList.toggle('is-active',active);button.setAttribute('aria-selected',active?'true':'false')});var rows=rowsForTab(state.activeTab).filter(sectionFilter),list=q('[data-msg-conversation-list]');q('[data-msg-list-label]').textContent=tabLabel(state.activeTab);q('[data-msg-list-count]').textContent=rows.length+' '+(state.activeTab==='direct'?(rows.length===1?'conversation':'conversations'):(rows.length===1?'channel':'channels'));list.innerHTML=rows.length?rows.map(function(r){return threadButton(r,state.activeTab)}).join(''):'<div class="pm-msg-empty-list">'+esc(tabEmpty(state.activeTab))+'</div>';q('[data-msg-unread]').textContent=Number((state.counts||{}).unread_messages||0);if(PM.initLucide)PM.initLucide()}
        function applyInit(data){state.direct=Array.isArray(data.direct_threads)?data.direct_threads:[];state.teams=Array.isArray(data.team_channels)?data.team_channels:[];state.projects=Array.isArray(data.project_channels)?data.project_channels:[];state.counts=data.counts||{};state.currentUser=data.current_user||{};state.canSend=Number(data.can_send||0)===1;renderSidebar();syncConversationPane();q('[data-msg-new-direct]').hidden=!state.canSend;q('[data-msg-scheduled-open]').hidden=!state.canSend;q('[data-msg-composer]').hidden=!state.canSend;q('[data-msg-readonly]').hidden=state.canSend}
        function loadInit(reopen){return PM.apiGet('messages/init').then(function(data){applyInit(data);loadReminders(true);if(reopen&&state.activeThreadId)return openThread(state.activeThreadId,false);return data}).catch(function(err){var message=err.message||'Unable to load PMS Messages.';toast('Messages unavailable',message,'danger');var list=q('[data-msg-conversation-list]');if(list)list.innerHTML='<div class="pm-msg-empty-list">'+esc(message)+'</div>';var empty=q('[data-msg-empty-state]');if(empty)empty.innerHTML='<div><span class="pm-msg-empty-icon"><i data-lucide="triangle-alert"></i></span><strong>Messages unavailable</strong><p>'+esc(message)+'</p></div>';if(PM.initLucide)PM.initLucide();throw err})}
        function openSource(type,threadId,sourceId){setActiveTab(type,true);if(type==='direct'&&threadId>0)return openThread(threadId,true);if((type==='team'||type==='project')&&sourceId>0){return PM.apiPost('messages/channel/ensure',{channel_type:type,source_id:sourceId}).then(function(data){if(data.team_channels)state.teams=data.team_channels;if(data.project_channels)state.projects=data.project_channels;if(data.counts)state.counts=data.counts;renderSidebar();return openThread(Number(data.thread_id||0),true)}).catch(function(err){toast('Channel unavailable',err.message||'Unable to open this channel.','danger')})}}
        function focusMessage(messageId){messageId=Number(messageId||0);if(!messageId)return;var row=root.querySelector('[data-msg-row="'+messageId+'"]');if(!row){toast('Message not found','The referenced message is not available in this conversation.','warning');return}root.querySelectorAll('.pm-msg-message-row.is-deep-linked').forEach(function(x){x.classList.remove('is-deep-linked')});row.classList.add('is-deep-linked');if(typeof row.scrollIntoView==='function')row.scrollIntoView({block:'center',behavior:'smooth'});window.setTimeout(function(){row.classList.remove('is-deep-linked')},4200)}
        function isCurrentThreadRequest(threadId,generation){return Number(threadId||0)>0&&Number(threadId)===Number(state.activeThreadId||0)&&Number(generation||0)===Number(state.threadLoadGeneration||0)}
        function applyThreadIfCurrent(data,threadId,generation){if(!isCurrentThreadRequest(threadId,generation))return false;if(data&&data.thread&&Number(data.thread.id||0)>0&&Number(data.thread.id)!==Number(threadId))return false;if(data&&data.thread)state.activeThread=data.thread;if(data&&data.counts)state.counts=data.counts;return true}
        function openThread(threadId,mobile,focusMessageId){threadId=Number(threadId||0);focusMessageId=Number(focusMessageId||0);if(!threadId)return Promise.resolve();var generation=++state.threadLoadGeneration;state.activeThreadId=threadId;state.threadQuery='';q('[data-msg-thread-search]').value='';q('[data-msg-empty-state]').hidden=true;q('[data-msg-chat]').hidden=false;if(mobile)root.classList.add('is-chat-open');q('[data-msg-message-list]').innerHTML='<div class="pm-msg-skeleton"><span></span><span></span><span></span></div>';renderSidebar();var path='messages/thread/'+encodeURIComponent(threadId)+(focusMessageId?'?message_id='+encodeURIComponent(focusMessageId):'');return PM.apiGet(path).then(function(data){if(!isCurrentThreadRequest(threadId,generation))return;state.activeThread=data.thread||null;state.counts=data.counts||state.counts;if(state.activeThread&&state.activeThread.thread_type)setActiveTab(String(state.activeThread.thread_type),true);renderThread();renderSidebar();if(!state.detailsTouched&&window.matchMedia&&window.matchMedia('(min-width: 1500px)').matches)setDetails(true,false);if(typeof PM.refreshNotifications==='function')PM.refreshNotifications(false);if(focusMessageId)window.setTimeout(function(){focusMessage(focusMessageId)},0)}).catch(function(err){if(!isCurrentThreadRequest(threadId,generation))return;toast('Conversation unavailable',err.message||'Unable to load conversation.','danger');q('[data-msg-message-list]').innerHTML='<div class="pm-msg-loading">'+esc(err.message||'Unable to load conversation.')+'</div>'})}
        function renderThread(){
            var t=state.activeThread;if(!t)return;
            var type=String(t.thread_type||'direct'),memberCount=((t.mentionables&&t.mentionables.users)||[]).length+(type==='direct'?0:1);
            var subtitle=type==='direct'?(t.subtitle||'Direct message'):[t.code,type==='team'?'Team channel':'Project channel',memberCount>0?memberCount+' member'+(memberCount===1?'':'s'):''].filter(Boolean).join(' · ');
            q('[data-msg-chat-title]').textContent=t.title||'Conversation';q('[data-msg-chat-subtitle]').textContent=subtitle||'PMS Messages';
            var av=q('[data-msg-chat-avatar]');av.className='pm-msg-avatar '+type;av.innerHTML=type==='direct'?esc(initials(t.title)):'<i data-lucide="'+(type==='team'?'users-round':'folder-kanban')+'"></i>';
            var detailsTitle=q('[data-msg-details-title]');if(detailsTitle)detailsTitle.textContent=type==='direct'?'Person Details':(type==='team'?'Team Details':'Project Context');
            var sourceOpen=q('[data-msg-source-open]');if(sourceOpen){var sourceId=Number(t.source_id||0);sourceOpen.hidden=type==='direct'||!sourceId;sourceOpen.setAttribute('data-source-type',type);sourceOpen.setAttribute('data-source-id',String(sourceId));sourceOpen.title=type==='team'?'Open Team workspace':'Open Project workspace';sourceOpen.setAttribute('aria-label',sourceOpen.title)}
            var pins=Array.isArray(t.pinned_messages)?t.pinned_messages:[],pinStrip=q('[data-msg-pin-strip]'),pinCopy=q('[data-msg-pin-copy]'),pinView=q('[data-msg-pin-view]');
            if(pinStrip){if(pins.length){var pin=pins[0],text=previewText(pin.body||'')||(Number(pin.has_attachments||0)===1?'Attachment':'Pinned message');pinCopy.innerHTML='<strong>Pinned:</strong> '+esc(text.slice(0,180));pinView.setAttribute('data-message-id',String(pin.message_id||pin.id||''));pinStrip.hidden=false}else{pinStrip.hidden=true;pinView.removeAttribute('data-message-id')}}
            state.canSend=Number(t.can_send != null ? t.can_send : (state.canSend ? 1 : 0))===1;q('[data-msg-composer]').hidden=!state.canSend;q('[data-msg-readonly]').hidden=state.canSend;
            renderMessages(Array.isArray(t.messages)?t.messages:[]);renderDetails();syncConversationPane();if(PM.initLucide)PM.initLucide()
        }
        function detailsFiles(messages){var seen={},out=[];(messages||[]).slice().reverse().forEach(function(m){(m.attachments||[]).forEach(function(a){var key=String(a.id||a.storage_path||a.original_file_name||'');if(key&&!seen[key]){seen[key]=1;out.push(a)}})});return out.slice(0,6)}
        function detailsContexts(messages){var seen={},out=[];(messages||[]).slice().reverse().forEach(function(m){(m.contexts||[]).forEach(function(c){var key=String(c.source_type||c.context_type||'')+':'+String(c.source_id||c.context_id||'');if(key!==':'&&!seen[key]){seen[key]=1;out.push(c)}})});return out.slice(0,6)}
        function renderDetails(){
            var box=q('[data-msg-details-content]'),t=state.activeThread;
            if(!box)return;
            if(!t){box.innerHTML='<div class="pm-msg-detail-empty">Open a conversation to see members, pinned messages, shared files and linked PMS items.</div>';return}
            var type=String(t.thread_type||'direct'),users=((t.mentionables&&t.mentionables.users)||[]).slice(),memberTotal=type==='direct'?1:users.length+1;
            var files=detailsFiles(t.messages||[]),contexts=detailsContexts(t.messages||[]),pins=Array.isArray(t.pinned_messages)?t.pinned_messages:[],saved=(t.messages||[]).filter(function(m){return Number(m.is_saved||0)===1&&Number(m.is_deleted||0)!==1}).slice().reverse().slice(0,6);
            var icon=type==='direct'?'user-round':(type==='team'?'users-round':'folder-kanban'),kind=type==='direct'?'Direct message':(type==='team'?'Team channel':'Project channel'),meta=[t.code,kind].filter(Boolean).join(' · '),memberHtml='';
            if(type==='direct'){
                memberHtml=users.length?users.slice(0,1).map(function(u){return '<span class="pm-msg-member-dot" title="'+esc(u.name||'ERP User')+'">'+esc(initials(u.name||'U'))+'</span>'}).join(''):'<span class="pm-msg-member-dot">'+esc(initials(t.title||'U'))+'</span>';
            }else{
                var memberRows=[{name:(state.currentUser||{}).display_name||'You'}].concat(users);
                memberHtml=memberRows.slice(0,7).map(function(u){return '<span class="pm-msg-member-dot" title="'+esc(u.name||'ERP User')+'">'+esc(initials(u.name||'U'))+'</span>'}).join('')+(memberRows.length>7?'<span class="pm-msg-member-dot">+'+(memberRows.length-7)+'</span>':'');
            }
            var pinsHtml=pins.length?pins.map(function(m){var text=previewText(m.body||'')||(Number(m.has_attachments||0)===1?'Attachment':'Message');return '<button class="pm-msg-detail-item" type="button" data-msg-focus-message="'+esc(m.message_id)+'"><span class="pm-msg-detail-icon"><i data-lucide="pin"></i></span><span class="pm-msg-detail-copy"><strong>'+esc(m.sender_name||'ERP User')+'</strong><span>'+esc(text.slice(0,110))+'</span></span></button>'}).join(''):'<div class="pm-msg-detail-empty">No messages are pinned in this conversation.</div>';
            var savedHtml=saved.length?saved.map(function(m){var text=previewText(m.body||'')||(Number(m.has_attachments||0)===1?'Attachment':'Message');return '<button class="pm-msg-detail-item" type="button" data-msg-focus-message="'+esc(m.id)+'"><span class="pm-msg-detail-icon"><i data-lucide="bookmark"></i></span><span class="pm-msg-detail-copy"><strong>'+esc(m.sender_name||'ERP User')+'</strong><span>'+esc(text.slice(0,110))+'</span></span></button>'}).join(''):'<div class="pm-msg-detail-empty">You have not saved a message from this conversation.</div>';
            var filesHtml=files.length?files.map(function(a){return '<a class="pm-msg-detail-item" href="'+esc(authUrl('messages/attachments/download/'+encodeURIComponent(a.id)))+'" target="_blank" rel="noopener"><span class="pm-msg-detail-icon"><i data-lucide="file-text"></i></span><span class="pm-msg-detail-copy"><strong>'+esc(a.original_file_name||'Attachment')+'</strong><span>'+esc(bytes(a.size_bytes))+'</span></span></a>'}).join(''):'<div class="pm-msg-detail-empty">No files have been shared in this conversation yet.</div>';
            var contextsHtml=contexts.length?contexts.map(function(c){if(Number(c.restricted||0)===1)return '<div class="pm-msg-detail-item"><span class="pm-msg-detail-icon"><i data-lucide="lock-keyhole"></i></span><span class="pm-msg-detail-copy"><strong>'+esc(c.title||'Restricted PMS item')+'</strong><span>Access is restricted</span></span></div>';return '<button class="pm-msg-detail-item" type="button" data-msg-open-context="1" data-context-type="'+esc(c.source_type||c.context_type||'')+'" data-context-id="'+esc(c.source_id||c.context_id||'')+'" data-comment-id="'+esc(c.comment_id||'')+'" data-target-page="'+esc(c.target_page||'projects')+'"><span class="pm-msg-detail-icon"><i data-lucide="'+esc(contextIcon(c.context_type||c.source_type))+'"></i></span><span class="pm-msg-detail-copy"><strong>'+esc((c.code?c.code+' · ':'')+(c.title||'PMS item'))+'</strong><span>'+esc((c.project_code?c.project_code+' · ':'')+(c.project_title||c.subtitle||contextRelationLabel(c.relation_type)))+'</span></span></button>'}).join(''):'<div class="pm-msg-detail-empty">No PMS records have been shared in this conversation yet.</div>';
            var sourceActions='';
            if(type==='team'&&Number(t.source_id||0)>0){
                sourceActions='<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>Team workspace</strong></div><div class="pm-msg-source-actions"><button class="pm-btn" type="button" data-msg-source-action="overview" data-source-type="team" data-source-id="'+esc(t.source_id)+'"><i data-lucide="external-link"></i> Open Team</button><button class="pm-btn" type="button" data-msg-source-action="members" data-source-type="team" data-source-id="'+esc(t.source_id)+'"><i data-lucide="users"></i> Members</button></div></section>';
            }else if(type==='project'&&Number(t.source_id||0)>0){
                sourceActions='<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>Project workspace</strong></div><div class="pm-msg-source-actions"><button class="pm-btn" type="button" data-msg-source-action="overview" data-source-type="project" data-source-id="'+esc(t.source_id)+'"><i data-lucide="external-link"></i> Open Project</button><button class="pm-btn" type="button" data-msg-source-action="board" data-source-type="project" data-source-id="'+esc(t.source_id)+'"><i data-lucide="columns-3"></i> Open Board</button></div></section>';
            }
            box.innerHTML='<div class="pm-msg-detail-identity"><span class="pm-msg-avatar '+esc(type)+'"><i data-lucide="'+icon+'"></i></span><div><strong>'+esc(t.title||'Conversation')+'</strong><span>'+esc(meta||(t.subtitle||'PMS Messages'))+'</span></div></div>'+
                sourceActions+
                '<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>'+(type==='direct'?'Person':'Members')+'</strong><span>'+esc(String(memberTotal))+'</span></div><div class="pm-msg-member-stack">'+memberHtml+'</div>'+(type==='direct'&&t.subtitle?'<div class="pm-msg-detail-empty" style="margin-top:7px">'+esc(t.subtitle)+'</div>':'')+'</section>'+
                '<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>Pinned Messages</strong><span>'+pins.length+'</span></div><div class="pm-msg-detail-list">'+pinsHtml+'</div></section>'+
                '<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>Saved Here</strong><span>'+Number(t.saved_count||saved.length)+'</span></div><div class="pm-msg-detail-list">'+savedHtml+'</div></section>'+
                '<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>Shared Files</strong><span>'+files.length+'</span></div><div class="pm-msg-detail-list">'+filesHtml+'</div></section>'+
                '<section class="pm-msg-detail-section"><div class="pm-msg-detail-section-head"><strong>Linked PMS Items</strong><span>'+contexts.length+'</span></div><div class="pm-msg-detail-list">'+contextsHtml+'</div></section>';
            if(PM.initLucide)PM.initLucide();
        }
        function setDetails(open,userInitiated){if(userInitiated)state.detailsTouched=true;state.detailsOpen=!!open;root.classList.toggle('is-details-open',state.detailsOpen);var panel=q('[data-msg-details]'),button=q('[data-msg-details-toggle]');if(panel)panel.setAttribute('aria-hidden',state.detailsOpen?'false':'true');if(button)button.setAttribute('aria-expanded',state.detailsOpen?'true':'false');if(state.detailsOpen)renderDetails()}
        function parentMap(messages){var m={};messages.forEach(function(x){m[String(x.id)]=x});return m}
        function attachmentHtml(a){return '<a class="pm-msg-attachment" href="'+esc(authUrl('messages/attachments/download/'+encodeURIComponent(a.id)))+'" target="_blank" rel="noopener"><i data-lucide="paperclip"></i><span>'+esc(a.original_file_name||'Attachment')+'</span><small>'+esc(bytes(a.size_bytes))+'</small></a>'}
        function contextRelationLabel(type){var map={shared:'Shared context',linked_work_item:'Linked work',converted_work_item:'Converted work',comment_created:'Added to discussion'};return map[String(type||'shared')]||'PMS context'}
        function contextIcon(type){var map={project:'folder-kanban',work_item:'square-check-big',milestone:'flag',meeting:'calendar-check',meeting_action:'list-checks',sprint:'repeat-2',release:'package-check',document:'file-text',timesheet:'clock-3',comment:'message-square-text'};return map[String(type||'')]||'link-2'}
        function contextCardsHtml(message){var cards=Array.isArray(message.contexts)?message.contexts:[];if(!cards.length)return '';return '<div class="pm-msg-contexts">'+cards.map(function(c){if(Number(c.restricted||0)===1)return '<div class="pm-msg-context-card is-restricted"><span class="pm-msg-context-icon"><i data-lucide="lock-keyhole"></i></span><span class="pm-msg-context-copy"><strong>'+esc(c.title||'Restricted PMS context')+'</strong><span>'+esc(c.subtitle||'You do not have access to the original record.')+'</span></span></div>';return '<button class="pm-msg-context-card" type="button" data-msg-open-context="1" data-context-type="'+esc(c.source_type||c.context_type||'')+'" data-context-id="'+esc(c.source_id||c.context_id||'')+'" data-comment-id="'+esc(c.comment_id||'')+'" data-target-page="'+esc(c.target_page||'projects')+'"><span class="pm-msg-context-icon"><i data-lucide="'+esc(contextIcon(c.context_type))+'"></i></span><span class="pm-msg-context-copy"><strong>'+esc((c.code?c.code+' · ':'')+(c.title||'PMS context'))+'</strong><span>'+esc((c.project_code?c.project_code+' · ':'')+(c.project_title||'Project')+(c.subtitle?' · '+c.subtitle:''))+'</span></span><span class="pm-msg-context-relation">'+esc(contextRelationLabel(c.relation_type))+'</span></button>'}).join('')+'</div>'}
        function openContextCard(button){if(!button)return;var type=button.getAttribute('data-context-type')||'',id=button.getAttribute('data-context-id')||'',page=button.getAttribute('data-target-page')||'projects',comment=button.getAttribute('data-comment-id')||'';if(!type||!id)return;var url=new URL(window.location.href);Array.prototype.slice.call(url.searchParams.keys()).forEach(function(k){if(k.indexOf('pm_context_')===0||k==='pm_comment_id')url.searchParams.delete(k)});url.searchParams.set('pm_context_type',type);url.searchParams.set('pm_context_id',id);if(comment)url.searchParams.set('pm_comment_id',comment);url.hash='#'+page;window.location.assign(url.toString())}
        function messageById(id){var rows=(state.activeThread&&state.activeThread.messages)||[];return rows.find(function(m){return String(m.id)===String(id)})||null}
        function projectOptions(selected){return state.projects.map(function(p){return '<option value="'+esc(p.source_id||'')+'" '+(String(selected||'')===String(p.source_id||'')?'selected':'')+'>'+esc((p.code?p.code+' · ':'')+(p.title||'Project'))+'</option>'}).join('')}
        function openConvertWork(id){var m=messageById(id);if(!m||!PM.openDrawer)return;var defaultProject=state.activeThread&&state.activeThread.thread_type==='project'?state.activeThread.source_id:'';var title=previewText(m.body||'').slice(0,180)||('Follow up from PMS message #'+id);PM.openDrawer('Convert Message to Work Item','<form class="pm-drawer-form" data-msg-convert-form data-message-id="'+esc(id)+'"><div class="pm-field"><label>Project</label><select data-msg-convert-project required><option value="">Choose project…</option>'+projectOptions(defaultProject)+'</select></div><div class="pm-field"><label>Title</label><input type="text" maxlength="220" data-msg-convert-title value="'+esc(title)+'" required></div><div class="pm-drawer-grid-2"><div class="pm-field"><label>Type</label><select data-msg-convert-type><option>Task</option><option>Issue</option><option>Change Request</option><option>Meeting Action</option></select></div><div class="pm-field"><label>Priority</label><select data-msg-convert-priority><option>Normal</option><option>High</option><option>Critical</option><option>Low</option></select></div></div><div class="pm-field"><label>Description</label><textarea rows="4" data-msg-convert-description>'+esc(previewText(m.body||''))+'</textarea></div><div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="message-convert-work-save"><i data-lucide="square-check-big"></i> Create Work Item</button></div></form>')}
        function saveConvertWork(source){var form=document.querySelector('[data-msg-convert-form]');if(!form)return;var id=form.getAttribute('data-message-id')||'';source.disabled=true;PM.apiPost('collaboration/messages/'+encodeURIComponent(id)+'/convert-work-item',{project_id:(form.querySelector('[data-msg-convert-project]')||{}).value||'',title:(form.querySelector('[data-msg-convert-title]')||{}).value||'',description:(form.querySelector('[data-msg-convert-description]')||{}).value||'',work_type:(form.querySelector('[data-msg-convert-type]')||{}).value||'Task',priority:(form.querySelector('[data-msg-convert-priority]')||{}).value||'Normal'}).then(function(data){if(PM.closeDrawer)PM.closeDrawer();if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}toast('Work Item created','The message is now linked to the new Work Item.','success')}).catch(function(err){source.disabled=false;toast('Work Item not created',err.message||'Unable to convert this message.','danger')})}
        function openLinkWork(id){if(!PM.openDrawer)return;PM.openDrawer('Link Message to Work Item','<div class="pm-page-loading-box"><div class="pm-spinner"></div><strong>Loading Work Items</strong><span>Retrieving work you can access.</span></div>');PM.apiGet('work-items/data?limit=250').then(function(data){var rows=Array.isArray(data.work_items)?data.work_items:[];PM.openDrawer('Link Message to Work Item','<form class="pm-drawer-form" data-msg-link-form data-message-id="'+esc(id)+'"><div class="pm-field"><label>Work Item</label><select data-msg-link-work required><option value="">Choose work item…</option>'+rows.map(function(w){return '<option value="'+esc(w.id||'')+'">'+esc((w.item_code||w.code||'Work')+' · '+(w.title||'Work Item')+(w.project_title?' · '+w.project_title:''))+'</option>'}).join('')+'</select></div><div class="pm-ui-note"><strong>Reference only</strong><span>This links the conversation to the existing Work Item. It does not duplicate the Work Item.</span></div><div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="message-link-work-save">Link Work Item</button></div></form>')}).catch(function(err){PM.openDrawer('Link Message to Work Item','<div class="pm-project-empty-hint"><strong>Work Items unavailable</strong><span>'+esc(err.message||'Unable to load Work Items.')+'</span></div>')})}
        function saveLinkWork(source){var form=document.querySelector('[data-msg-link-form]');if(!form)return;var id=form.getAttribute('data-message-id')||'',work=(form.querySelector('[data-msg-link-work]')||{}).value||'';if(!work){toast('Work Item required','Choose a Work Item to link.','warning');return}source.disabled=true;PM.apiPost('collaboration/messages/'+encodeURIComponent(id)+'/link-work-item',{work_item_id:work}).then(function(data){if(PM.closeDrawer)PM.closeDrawer();if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}toast('Work Item linked','The message now references the Work Item.','success')}).catch(function(err){source.disabled=false;toast('Link failed',err.message||'Unable to link the Work Item.','danger')})}
        function addMessageToDiscussion(id){var m=messageById(id);if(!m)return;var target=null;(m.contexts||[]).some(function(c){if(Number(c.restricted||0)!==1){target=c;return true}return false});if(target){return postMessageComment(id,target.context_type||target.source_type,target.context_id||target.source_id)}if(state.activeThread&&state.activeThread.thread_type==='project'&&state.activeThread.source_id){return postMessageComment(id,'project',state.activeThread.source_id)}if(!PM.openDrawer)return;PM.openDrawer('Add Message to Project Discussion','<form class="pm-drawer-form" data-msg-comment-form data-message-id="'+esc(id)+'"><div class="pm-field"><label>Project</label><select data-msg-comment-project required><option value="">Choose project…</option>'+projectOptions('')+'</select></div><div class="pm-drawer-actions"><button class="pm-btn" type="button" data-pm-drawer-close>Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-pm-action="message-add-comment-save">Add to Discussion</button></div></form>')}
        function postMessageComment(id,type,targetId){return PM.apiPost('collaboration/messages/'+encodeURIComponent(id)+'/add-comment',{object_type:type,object_id:targetId}).then(function(data){if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}if(PM.closeDrawer)PM.closeDrawer();toast('Added to discussion','The message was copied into the selected contextual discussion with a traceable message link.','success')}).catch(function(err){toast('Discussion not updated',err.message||'Unable to add this message as a comment.','danger')})}
        function saveMessageComment(source){var form=document.querySelector('[data-msg-comment-form]');if(!form)return;var id=form.getAttribute('data-message-id')||'',project=(form.querySelector('[data-msg-comment-project]')||{}).value||'';if(!project){toast('Project required','Choose a Project.','warning');return}postMessageComment(id,'project',project)}
        function reactionButtons(m){
            var reactions=Array.isArray(m.reactions)?m.reactions:[];
            if(!reactions.length)return '';
            return '<div class="pm-msg-reactions">'+reactions.map(function(r){var active=Number(r.reacted_by_me||0)===1;return '<button class="pm-msg-reaction-chip '+(active?'is-active':'')+'" type="button" data-msg-reaction="'+esc(m.id)+'" data-reaction-key="'+esc(r.key||'')+'" '+(!state.canSend?'disabled':'')+' title="'+(active?'Remove reaction':'React')+'"><span>'+esc(r.emoji||'')+'</span><span>'+esc(r.count||0)+'</span></button>'}).join('')+'</div>';
        }
        function messageDayKey(value){var d=utcDate(value);if(!d)return '';return [d.getFullYear(),String(d.getMonth()+1).padStart(2,'0'),String(d.getDate()).padStart(2,'0')].join('-')}
        function messageDayLabel(value){var d=utcDate(value);if(!d)return '';var now=new Date(),today=new Date(now.getFullYear(),now.getMonth(),now.getDate()),day=new Date(d.getFullYear(),d.getMonth(),d.getDate()),diff=Math.round((today-day)/86400000);if(diff===0)return 'Today';if(diff===1)return 'Yesterday';return d.toLocaleDateString([],{day:'2-digit',month:'short',year:d.getFullYear()===now.getFullYear()?undefined:'numeric'})}
        function renderMessages(messages){
            var box=q('[data-msg-message-list]');
            if(!messages.length){box.innerHTML='<div class="pm-msg-loading">No messages yet. Start the conversation.</div>';return}
            var map=parentMap(messages),lastDay='';
            box.innerHTML=messages.map(function(m){
                var mine=Number(m.is_mine||0)===1,deleted=Number(m.is_deleted||0)===1,parent=m.parent_message_id?map[String(m.parent_message_id)]:null,reminder=state.reminderMap[String(m.id)]||null;
                var body=deleted?'<span class="pm-msg-deleted">Message deleted</span>':renderRichBody(m.body||'');
                var reply=parent?'<div class="pm-msg-reply-ref"><strong>'+esc(parent.sender_name||'User')+'</strong><br>'+esc(Number(parent.is_deleted||0)===1?'Message deleted':previewText(parent.body||'Attachment').slice(0,120))+'</div>':'';
                var atts=!deleted&&Array.isArray(m.attachments)&&m.attachments.length?'<div class="pm-msg-attachments">'+m.attachments.map(attachmentHtml).join('')+'</div>':'';
                var contexts=!deleted?contextCardsHtml(m):'';
                var states='';
                if(!deleted&&Number(m.is_pinned||0)===1)states+='<span class="pm-msg-message-state"><i data-lucide="pin"></i> Pinned</span>';
                if(!deleted&&Number(m.is_saved||0)===1)states+='<span class="pm-msg-message-state"><i data-lucide="bookmark"></i> Saved</span>';
                if(!deleted&&reminder&&String(reminder.status||'pending')==='pending')states+='<span class="pm-msg-message-state"><i data-lucide="alarm-clock"></i> Follow-up '+esc(fmtDateTimeUtc(reminder.remind_at_utc))+'</span>';
                var actions='';
                if(!deleted){
                    actions='<div class="pm-msg-message-actions">';
                    if(state.canSend){actions+='<button type="button" data-msg-reply="'+m.id+'">Reply</button><span class="pm-msg-reaction-quick"><button type="button" data-msg-reaction="'+m.id+'" data-reaction-key="like" title="Like">👍</button><button type="button" data-msg-reaction="'+m.id+'" data-reaction-key="love" title="Love">❤️</button><button type="button" data-msg-reaction="'+m.id+'" data-reaction-key="done" title="Done">✅</button><button type="button" data-msg-reaction="'+m.id+'" data-reaction-key="eyes" title="Eyes">👀</button></span>'}
                    actions+='<button class="'+(Number(m.is_saved||0)===1?'is-active':'')+'" type="button" data-msg-save="'+m.id+'">'+(Number(m.is_saved||0)===1?'Unsave':'Save')+'</button><details class="pm-msg-message-more"><summary title="More actions" aria-label="More message actions"><i data-lucide="ellipsis"></i></summary><div class="pm-msg-message-more-menu"><button class="'+(reminder?'is-active':'')+'" type="button" data-msg-remind="'+m.id+'">'+(reminder?'Reschedule follow-up':'Remind me')+'</button>';
                    if(state.canSend){actions+='<button class="'+(Number(m.is_pinned||0)===1?'is-active':'')+'" type="button" data-msg-pin="'+m.id+'">'+(Number(m.is_pinned||0)===1?'Unpin message':'Pin message')+'</button><button type="button" data-msg-link-work="'+m.id+'">Link Work Item</button><button type="button" data-msg-convert-work="'+m.id+'">Convert to Work Item</button><button type="button" data-msg-add-comment="'+m.id+'">Add as Comment</button>'+(mine?'<div class="pm-msg-action-separator"></div><button type="button" data-msg-edit="'+m.id+'">Edit message</button><button class="is-danger" type="button" data-msg-delete="'+m.id+'">Delete message</button>':'')}
                    actions+='</div></details></div>';
                }
                var day=messageDayKey(m.created_at),separator='';if(day&&day!==lastDay){separator='<div class="pm-msg-day-separator">'+esc(messageDayLabel(m.created_at))+'</div>';lastDay=day}
                return separator+'<div class="pm-msg-message-row '+(mine?'is-mine':'')+'" data-msg-row="'+m.id+'"><span class="pm-msg-bubble-avatar">'+esc(initials(m.sender_name||'U'))+'</span><article class="pm-msg-message-card">'+reply+'<div class="pm-msg-message-meta"><strong>'+esc(m.sender_name||'ERP User')+'</strong><span>'+esc(fmtTime(m.created_at))+'</span>'+(m.edited_at?'<span>edited</span>':'')+states+'</div>'+(m.body?'<div class="pm-msg-message-body" data-msg-body="'+m.id+'">'+body+'</div>':'<div class="pm-msg-message-body" data-msg-body="'+m.id+'"></div>')+contexts+atts+reactionButtons(m)+actions+'</article></div>';
            }).join('');
            if(PM.initLucide)PM.initLucide();box.scrollTop=box.scrollHeight;
        }
        function setReply(id){var msgs=(state.activeThread&&state.activeThread.messages)||[],m=msgs.find(function(x){return String(x.id)===String(id)});if(!m)return;state.replyTo=m;q('[data-msg-reply-name]').textContent='Replying to '+(m.sender_name||'ERP User');q('[data-msg-reply-preview]').textContent=previewText(m.body||'Attachment').slice(0,150);q('[data-msg-reply-banner]').hidden=false;q('[data-msg-input]').focus()}
        function clearReply(){state.replyTo=null;q('[data-msg-reply-banner]').hidden=true}
        function startEdit(id){var msgs=(state.activeThread&&state.activeThread.messages)||[],m=msgs.find(function(x){return String(x.id)===String(id)});if(!m||!m.is_mine)return;var body=q('[data-msg-body="'+id+'"]');if(!body)return;body.innerHTML='<div class="pm-msg-edit-box"><textarea data-msg-edit-input="'+id+'">'+esc(m.body||'')+'</textarea><div class="pm-msg-edit-actions"><button class="pm-btn" type="button" data-msg-edit-cancel="'+id+'">Cancel</button><button class="pm-btn pm-btn-primary" type="button" data-msg-edit-save="'+id+'">Save</button></div></div>';var input=q('[data-msg-edit-input="'+id+'"]');if(input){input.focus();input.setSelectionRange(input.value.length,input.value.length)}}
        function saveEdit(id){var input=q('[data-msg-edit-input="'+id+'"]');if(!input)return;var text=input.value.trim();PM.apiPost('messages/update/'+encodeURIComponent(id),{body:text}).then(function(data){if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}toast('Message updated','Your message was saved.','success')}).catch(function(err){toast('Message not updated',err.message||'Unable to update message.','danger')})}
        function cancelEdit(){renderThread()}
        function deleteMessage(id){openConfirm({title:'Delete message?',message:'This message will be removed from the conversation. Existing audit history remains available to PMS administrators where applicable.',confirmLabel:'Delete message',tone:'danger'}).then(function(ok){if(!ok)return;PM.apiPost('messages/delete/'+encodeURIComponent(id),{}).then(function(data){if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}toast('Message deleted','The message was removed.','success')}).catch(function(err){toast('Message not deleted',err.message||'Unable to delete message.','danger')})})}
        function toggleSavedMessage(id,refreshSavedModal){
            id=Number(id||0);if(!id)return;
            PM.apiPost('messages/save/'+encodeURIComponent(id),{}).then(function(data){
                if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}
                if(refreshSavedModal)loadSavedMessages();
                toast(Number(data.saved||0)===1?'Message saved':'Removed from Saved',Number(data.saved||0)===1?'You can return to it from Saved Messages.':'The message is no longer in your Saved list.','success');
            }).catch(function(err){toast('Saved Messages not updated',err.message||'Unable to update this saved message.','danger')})
        }
        function togglePinnedMessage(id){
            id=Number(id||0);if(!id)return;
            PM.apiPost('messages/pin/'+encodeURIComponent(id),{}).then(function(data){
                if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}
                toast(Number(data.pinned||0)===1?'Message pinned':'Message unpinned',Number(data.pinned||0)===1?'The message is now available from Conversation Details.':'The message was removed from Conversation Details.','success');
            }).catch(function(err){toast('Pin not updated',err.message||'Unable to update the pinned message.','danger')})
        }
        function toggleMessageReaction(id,key){
            id=Number(id||0);key=String(key||'').trim();if(!id||!key)return;
            PM.apiPost('messages/reaction/'+encodeURIComponent(id),{reaction_key:key}).then(function(data){if(data.thread&&Number(data.thread.id||0)===Number(state.activeThreadId||0)){state.activeThread=data.thread;renderThread()}}).catch(function(err){toast('Reaction not updated',err.message||'Unable to update this reaction.','danger')})
        }
        function closeSavedModal(){q('[data-msg-saved-modal]').hidden=true}
        function renderSavedMessages(rows){
            var box=q('[data-msg-saved-results]');rows=Array.isArray(rows)?rows:[];
            if(!rows.length){box.innerHTML='<div class="pm-msg-empty-list">No saved messages yet. Use <strong>Save</strong> on any message to keep a private reference here.</div>';return}
            box.innerHTML=rows.map(function(m){
                var text=previewText(m.body||'')||(Number(m.has_attachments||0)===1?'Attachment':'Message');
                var meta=[m.thread_code,m.thread_title,m.sender_name,fmtTime(m.created_at)].filter(Boolean).join(' · ');
                var icon=m.thread_type==='team'?'users-round':(m.thread_type==='project'?'folder-kanban':'user-round');
                return '<div class="pm-msg-saved-row"><span class="pm-msg-avatar '+esc(m.thread_type||'direct')+'"><i data-lucide="'+icon+'"></i></span><button class="pm-msg-saved-row-main" type="button" data-msg-saved-jump="'+esc(m.thread_id)+'" data-message-id="'+esc(m.message_id)+'"><strong>'+esc(text.slice(0,150))+'</strong><span>'+esc(meta)+'</span></button><span class="pm-msg-saved-row-actions"><button class="pm-btn pm-msg-icon-btn" type="button" data-msg-saved-remove="'+esc(m.message_id)+'" title="Remove from Saved" aria-label="Remove from Saved"><i data-lucide="bookmark-x"></i></button></span></div>';
            }).join('');
            if(PM.initLucide)PM.initLucide();
        }
        function loadSavedMessages(){
            var box=q('[data-msg-saved-results]');box.innerHTML='<div class="pm-msg-empty-list">Loading saved messages…</div>';
            return PM.apiGet('messages/saved?limit=100').then(function(data){renderSavedMessages(data.messages||[])}).catch(function(err){box.innerHTML='<div class="pm-msg-empty-list">'+esc(err.message||'Unable to load saved messages.')+'</div>'})
        }
        function openSavedModal(){q('[data-msg-saved-modal]').hidden=false;loadSavedMessages()}
        function updateReminderMap(rows){
            state.reminderMap={};(rows||[]).forEach(function(r){if(String(r.status||'pending')==='pending'||String(r.status||'')==='processing')state.reminderMap[String(r.message_id||'')]=r});
            if(state.activeThread)renderThread();
        }
        function renderReminders(rows){
            var box=q('[data-msg-reminders-results]');if(!box)return;
            if(!rows.length){box.innerHTML='<div class="pm-msg-empty-list">No pending follow-ups. Use <strong>Remind me</strong> on any message.</div>';return}
            box.innerHTML=rows.map(function(r){var failed=String(r.status||'')==='failed',text=previewText(r.body||'')||(Number(r.has_attachments||0)===1?'Attachment':'Message'),meta=[r.thread_code,r.thread_title,failed?'Failed':fmtDateTimeUtc(r.remind_at_utc)].filter(Boolean).join(' · ');return '<div class="pm-msg-utility-row '+(failed?'is-failed':'')+'"><span class="pm-msg-avatar '+esc(r.thread_type||'direct')+'"><i data-lucide="alarm-clock"></i></span><button class="pm-msg-utility-main" type="button" data-msg-reminder-jump="'+esc(r.thread_id)+'" data-message-id="'+esc(r.message_id)+'" '+(Number(r.accessible||0)!==1?'disabled':'')+'><strong>'+esc(text.slice(0,150))+'</strong><span>'+esc(meta)+(failed&&r.last_error?' · '+esc(r.last_error):'')+'</span></button><span class="pm-msg-utility-actions">'+(Number(r.accessible||0)===1?'<button class="pm-btn pm-msg-icon-btn" type="button" data-msg-reminder-reschedule="'+esc(r.message_id)+'" data-thread-id="'+esc(r.thread_id)+'" title="Reschedule"><i data-lucide="calendar-clock"></i></button>':'')+'<button class="pm-btn pm-msg-icon-btn" type="button" data-msg-reminder-cancel="'+esc(r.id)+'" title="Cancel follow-up"><i data-lucide="x"></i></button></span></div>'}).join('');if(PM.initLucide)PM.initLucide()
        }
        function loadReminders(silent){
            return PM.apiGet('messages/reminders?limit=150').then(function(data){var rows=Array.isArray(data.reminders)?data.reminders:[];updateReminderMap(rows);if(!silent||!q('[data-msg-reminders-modal]').hidden)renderReminders(rows);return rows}).catch(function(err){if(!silent){var box=q('[data-msg-reminders-results]');if(box)box.innerHTML='<div class="pm-msg-empty-list">'+esc(err.message||'Unable to load follow-ups.')+'</div>'}return []})
        }
        function openRemindersModal(){q('[data-msg-reminders-modal]').hidden=false;var box=q('[data-msg-reminders-results]');if(box)box.innerHTML='<div class="pm-msg-empty-list">Loading follow-ups…</div>';loadReminders(false)}
        function closeRemindersModal(){q('[data-msg-reminders-modal]').hidden=true}
        function openReminderSet(messageId){
            messageId=Number(messageId||0);var m=messageById(messageId);if(!m)return;state.reminderMessageId=messageId;var existing=state.reminderMap[String(messageId)]||null,tz=browserTimezone();q('[data-msg-reminder-timezone]').value=tz;q('[data-msg-reminder-at]').value=existing&&existing.remind_at_utc?localInputValue(utcDate(existing.remind_at_utc)):futureLocal(60);q('[data-msg-reminder-title]').textContent='Follow up on '+(m.sender_name||'this message');q('[data-msg-reminder-preview]').textContent=previewText(m.body||'Attachment').slice(0,220)||'Attachment';q('[data-msg-reminder-set-modal]').hidden=false
        }
        function closeReminderSet(){q('[data-msg-reminder-set-modal]').hidden=true;state.reminderMessageId=0}
        function submitReminder(){
            var id=Number(state.reminderMessageId||0),at=q('[data-msg-reminder-at]').value,tz=browserTimezone();if(!id||!at)return;var btn=q('[data-msg-reminder-form] button[type="submit"]');btn.disabled=true;PM.apiPost('messages/reminder/'+encodeURIComponent(id),{remind_at:at,timezone:tz}).then(function(data){btn.disabled=false;closeReminderSet();toast('Follow-up set','PMS will remind you at '+fmtDateTimeUtc(data.remind_at_utc||'')+'.','success');loadReminders(true)}).catch(function(err){btn.disabled=false;toast('Follow-up not set',err.message||'Unable to create the reminder.','danger')})
        }
        function renderScheduled(rows){
            var box=q('[data-msg-scheduled-results]');if(!box)return;
            if(!rows.length){box.innerHTML='<div class="pm-msg-empty-list">No pending scheduled messages.</div>';return}
            box.innerHTML=rows.map(function(r){var failed=String(r.status||'')==='failed',processing=String(r.status||'')==='processing',text=previewText(r.body||'').slice(0,160),meta=[r.thread_code,r.thread_title,failed?'Failed':(processing?'Sending…':fmtDateTimeUtc(r.scheduled_for_utc))].filter(Boolean).join(' · ');return '<div class="pm-msg-utility-row '+(failed?'is-failed':'')+'"><span class="pm-msg-avatar '+esc(r.thread_type||'direct')+'"><i data-lucide="clock-3"></i></span><button class="pm-msg-utility-main" type="button" data-msg-scheduled-jump="'+esc(r.thread_id)+'" '+(Number(r.accessible||0)!==1?'disabled':'')+'><strong>'+esc(text||'Scheduled message')+'</strong><span>'+esc(meta)+(failed&&r.last_error?' · '+esc(r.last_error):'')+'</span></button><span class="pm-msg-utility-actions">'+(!processing&&Number(r.accessible||0)===1?'<button class="pm-btn pm-msg-icon-btn" type="button" data-msg-scheduled-edit="'+esc(r.id)+'" data-scheduled-row="'+esc(encodeURIComponent(JSON.stringify(r)))+'" title="Edit scheduled message"><i data-lucide="pencil"></i></button>':'')+(!processing?'<button class="pm-btn pm-msg-icon-btn" type="button" data-msg-scheduled-cancel="'+esc(r.id)+'" title="Cancel scheduled message"><i data-lucide="x"></i></button>':'')+'</span></div>'}).join('');if(PM.initLucide)PM.initLucide()
        }
        function loadScheduled(){
            var box=q('[data-msg-scheduled-results]');if(box)box.innerHTML='<div class="pm-msg-empty-list">Loading scheduled messages…</div>';return PM.apiGet('messages/scheduled?limit=150').then(function(data){var rows=Array.isArray(data.scheduled_messages)?data.scheduled_messages:[];renderScheduled(rows);return rows}).catch(function(err){if(box)box.innerHTML='<div class="pm-msg-empty-list">'+esc(err.message||'Unable to load scheduled messages.')+'</div>';return []})
        }
        function openScheduledModal(){if(!state.canSend)return;q('[data-msg-scheduled-modal]').hidden=false;loadScheduled()}
        function closeScheduledModal(){q('[data-msg-scheduled-modal]').hidden=true}
        function openScheduleCompose(row){
            if(!state.canSend)return;row=row||null;if(!row&&!state.activeThreadId)return;if(!row&&state.files.length){toast('Attachments cannot be scheduled yet','Remove the selected attachments or send this message immediately.','warning');return}var body=row?String(row.body||''):q('[data-msg-input]').value.trim();if(!body){toast('Message required','Type the message you want to schedule first.','warning');return}state.scheduledEditingId=row?Number(row.id||0):0;state.scheduledEditingRow=row;q('[data-msg-schedule-title]').textContent=row?'Edit Scheduled Message':'Schedule Message';q('[data-msg-schedule-body]').value=body;q('[data-msg-schedule-at]').value=row&&row.scheduled_for_utc?localInputValue(utcDate(row.scheduled_for_utc)):futureLocal(30);q('[data-msg-schedule-timezone]').value=browserTimezone();q('[data-msg-schedule-compose-modal]').hidden=false;setTimeout(function(){q('[data-msg-schedule-body]').focus()},0)
        }
        function closeScheduleCompose(){q('[data-msg-schedule-compose-modal]').hidden=true;state.scheduledEditingId=0;state.scheduledEditingRow=null}
        function submitScheduled(){
            var editing=Number(state.scheduledEditingId||0),row=state.scheduledEditingRow,body=q('[data-msg-schedule-body]').value.trim(),at=q('[data-msg-schedule-at]').value,tz=browserTimezone();if(!body||!at)return;var btn=q('[data-msg-schedule-save]');btn.disabled=true;var payload={body:body,scheduled_for:at,timezone:tz},request;if(editing){request=PM.apiPost('messages/scheduled/'+encodeURIComponent(editing),payload)}else{payload.thread_id=state.activeThreadId;payload.parent_message_id=state.replyTo?state.replyTo.id:0;request=PM.apiPost('messages/schedule',payload)}request.then(function(data){btn.disabled=false;closeScheduleCompose();if(!editing){q('[data-msg-input]').value='';clearReply()}toast(editing?'Scheduled message updated':'Message scheduled',editing?'The scheduled message has been updated.':'It will be delivered by the PMS server at '+fmtDateTimeUtc(data.scheduled_for_utc||'')+'.','success');if(!q('[data-msg-scheduled-modal]').hidden)loadScheduled()}).catch(function(err){btn.disabled=false;toast('Schedule not saved',err.message||'Unable to schedule this message.','danger')})
        }
        function cancelReminder(id){id=Number(id||0);if(!id)return;PM.apiPost('messages/reminders/'+encodeURIComponent(id)+'/cancel',{}).then(function(){toast('Follow-up cancelled','The reminder was removed.','success');loadReminders(false)}).catch(function(err){toast('Follow-up not cancelled',err.message||'Unable to cancel the reminder.','danger')})}
        function cancelScheduled(id){id=Number(id||0);if(!id)return;openConfirm({title:'Cancel scheduled message?',message:'The scheduled message will be cancelled and will not be delivered.',confirmLabel:'Cancel message',tone:'danger'}).then(function(ok){if(!ok)return;PM.apiPost('messages/scheduled/'+encodeURIComponent(id)+'/cancel',{}).then(function(){toast('Scheduled message cancelled','The message will not be delivered.','success');loadScheduled()}).catch(function(err){toast('Scheduled message not cancelled',err.message||'Unable to cancel the scheduled message.','danger')})})}
        function renderFiles(){var box=q('[data-msg-file-preview]'),failed=!!state.filesFailed;box.hidden=!state.files.length;box.innerHTML=(failed?'<span class="pm-msg-file-note">Upload failed. Press Send to retry these file(s), or remove them.</span>':'')+state.files.map(function(f,i){return '<span class="pm-msg-file-chip'+(failed?' is-failed':'')+'"><i data-lucide="'+(failed?'alert-triangle':'paperclip')+'"></i><span>'+esc(f.name)+'</span><button type="button" data-msg-file-remove="'+i+'" aria-label="Remove file">×</button></span>'}).join('');if(PM.initLucide)PM.initLucide()}
        // Each file is uploaded independently so one rejection cannot abort the
        // remaining files or hide which ones already succeeded. The caller gets
        // back only the files that still need a retry.
        function uploadFiles(messageId,files,targetThreadId,generation){files=(files||[]).slice();if(!files.length)return Promise.resolve({failed:[],error:null});var failed=[],lastError=null,chain=Promise.resolve();files.forEach(function(file){chain=chain.then(function(){var fd=new FormData();fd.append('file',file);return PM.apiFormPost('messages/attachments/upload/'+encodeURIComponent(messageId),fd).then(function(data){if(isCurrentThreadRequest(targetThreadId,generation)){state.activeThread=data.thread||state.activeThread}}).catch(function(err){failed.push(file);lastError=err})})});return chain.then(function(){return {failed:failed,error:lastError}})}
        function silentRefreshInit(){
            if(state.destroyed||document.hidden)return Promise.resolve();
            return PM.apiGet('messages/init').then(function(data){applyInit(data)}).catch(function(){/* background refresh stays silent */})
        }
        function silentRefreshActiveThread(){
            if(state.destroyed||state.pollBusy||document.hidden||!state.activeThreadId)return Promise.resolve();state.pollBusy=true;
            var requestThreadId=Number(state.activeThreadId||0),generation=Number(state.threadLoadGeneration||0);
            var box=q('[data-msg-message-list]'),nearBottom=box?((box.scrollHeight-box.scrollTop-box.clientHeight)<90):true,previousTop=box?box.scrollTop:0;
            var activeQuery=String(state.threadQuery||'');
            return PM.apiGet('messages/thread/'+encodeURIComponent(requestThreadId)+(activeQuery?'?q='+encodeURIComponent(activeQuery):'')).then(function(data){
                if(!applyThreadIfCurrent(data,requestThreadId,generation))return;
                renderThread();if(box&&!nearBottom)box.scrollTop=previousTop
            }).catch(function(){/* normal polling stays silent */}).then(function(){return silentRefreshInit()}).finally(function(){state.pollBusy=false})
        }
        function startMessagePolling(){
            if(state.pollTimer)window.clearInterval(state.pollTimer);
            if(state.destroyed)return;
            state.pollTimer=window.setInterval(function(){if(state.destroyed||document.hidden)return;if(state.activeThreadId)silentRefreshActiveThread();else silentRefreshInit()},25000)
        }
        // The shell swaps pages by replacing innerHTML, so this instance must release
        // its poller and its document/window listeners itself. Without this, every
        // return to Messages left another 25s poller running, and those detached
        // pollers kept marking threads read (GET thread marks read server-side).
        function teardownMessagesPage(){
            if(state.destroyed)return;
            state.destroyed=true;
            if(state.pollTimer){window.clearInterval(state.pollTimer);state.pollTimer=null}
            clearTimeout(state.userSearchTimer);clearTimeout(state.threadSearchTimer);
            window.removeEventListener('resize',onWindowResize);
            document.removeEventListener('visibilitychange',onVisibilityChange);
            if(window.PMSMessagesPage&&window.PMSMessagesPage.instance===state)window.PMSMessagesPage=null;
        }
        function endSend(btn){state.sending=false;if(btn)btn.disabled=false}
        function afterSend(targetThreadId,generation){if(!isCurrentThreadRequest(targetThreadId,generation)){loadInit(false);return}renderThread();loadInit(false)}
        // A partial failure must never look like "nothing was sent". The text is
        // already committed at this point, so the failed files are kept in the
        // composer and bound to the message/thread they belong to.
        function applyUploadResult(result,messageId,targetThreadId,generation){
            var failed=(result&&result.failed)||[];
            if(!failed.length){state.pendingAttachments=null;state.filesFailed=false;state.files=[];renderFiles();afterSend(targetThreadId,generation);return}
            state.pendingAttachments={message_id:messageId,thread_id:targetThreadId};
            state.filesFailed=true;state.files=failed.slice();renderFiles();
            afterSend(targetThreadId,generation);
            toast('Message sent, attachment failed',((result&&result.error&&result.error.message)||'The file could not be uploaded.')+' The message text was delivered once. Press Send again in this conversation to retry the remaining file(s).','danger')
        }
        function retryAttachments(){
            var pending=state.pendingAttachments,btn=q('[data-msg-send]');
            var targetThreadId=Number(state.activeThreadId||0),generation=Number(state.threadLoadGeneration||0);
            var messageId=Number(pending.message_id||0),files=state.files.slice();
            state.sending=true;btn.disabled=true;
            uploadFiles(messageId,files,targetThreadId,generation).then(function(result){
                endSend(btn);applyUploadResult(result,messageId,targetThreadId,generation)
            }).catch(function(err){endSend(btn);toast('Attachment not uploaded',err.message||'Unable to upload the file.','danger')})
        }
        function send(){
            if(!state.activeThreadId||!state.canSend)return;
            if(state.sending)return; // keyboard Enter bypasses the disabled button
            var input=q('[data-msg-input]'),body=input.value.trim();
            var pending=state.pendingAttachments;
            // Retry stays bound to the original message and conversation. In any
            // other thread the pending marker is dropped so a retry can never
            // attach to the wrong message.
            if(pending&&Number(pending.thread_id||0)!==Number(state.activeThreadId||0)){state.pendingAttachments=null;state.filesFailed=false;pending=null}
            if(pending&&!body&&state.files.length){retryAttachments();return}
            if(!body&&!state.files.length)return;
            var btn=q('[data-msg-send]');state.sending=true;btn.disabled=true;
            var targetThreadId=Number(state.activeThreadId||0),generation=Number(state.threadLoadGeneration||0),replyId=state.replyTo?state.replyTo.id:0;
            var outgoing=state.files.slice();
            PM.apiPost('messages/send',{thread_id:targetThreadId,body:body,parent_message_id:replyId,attachment_only:(!body&&outgoing.length)?1:0}).then(function(data){
                var id=Number(data.message_id||0);
                if(isCurrentThreadRequest(targetThreadId,generation)){state.activeThread=data.thread||state.activeThread}
                // The text is persisted now. Clear it immediately so no retry path
                // can send it a second time, but keep anything typed since.
                if(input.value.trim()===body)input.value='';
                clearReply();state.pendingAttachments=null;state.filesFailed=false;
                if(id<=0){state.files=[];renderFiles();endSend(btn);afterSend(targetThreadId,generation);toast('Attachments skipped','The message was delivered but the server did not return a message id, so files were not attached.','danger');return}
                return uploadFiles(id,outgoing,targetThreadId,generation).then(function(result){
                    endSend(btn);applyUploadResult(result,id,targetThreadId,generation)
                })
            }).catch(function(err){endSend(btn);toast('Message not sent',err.message||'Unable to send message.','danger')})
        }
        function mentionContext(text,caret){var before=text.slice(0,caret),m=before.match(/(^|\s)@([^\s@]*)$/);return m?{query:m[2]||'',start:caret-(m[2]||'').length-1}:null}
        function renderMentionMenu(){var input=q('[data-msg-input]'),menu=q('[data-msg-mention-menu]'),mc=mentionContext(input.value,input.selectionStart||0);if(!mc||!state.activeThread){menu.hidden=true;return}var mentionables=state.activeThread.mentionables||{users:[],teams:[]},needle=mc.query.toLowerCase(),items=[];(mentionables.users||[]).forEach(function(x){if(!needle||String(x.name||'').toLowerCase().indexOf(needle)>=0)items.push(x)});(mentionables.teams||[]).forEach(function(x){if(!needle||String(x.name||'').toLowerCase().indexOf(needle)>=0)items.push(x)});items=items.slice(0,10);if(!items.length){menu.hidden=true;return}menu._mentionStart=mc.start;menu.innerHTML=items.map(function(x){return '<button class="pm-msg-mention-item" type="button" data-msg-mention-type="'+esc(x.type)+'" data-msg-mention-id="'+esc(x.id)+'" data-msg-mention-name="'+esc(x.name)+'"><strong>@'+esc(x.name)+'</strong><span>'+esc(x.detail||x.type)+'</span></button>'}).join('');menu.hidden=false}
        function insertMention(button){var input=q('[data-msg-input]'),menu=q('[data-msg-mention-menu]'),start=Number(menu._mentionStart||0),end=input.selectionStart||input.value.length,name=button.getAttribute('data-msg-mention-name')||'User',type=button.getAttribute('data-msg-mention-type')||'user',id=button.getAttribute('data-msg-mention-id')||'';var token='@['+name+']('+type+':'+id+') ';input.value=input.value.slice(0,start)+token+input.value.slice(end);var pos=start+token.length;input.focus();input.setSelectionRange(pos,pos);menu.hidden=true}
        function searchThread(){if(!state.activeThreadId)return;var query=q('[data-msg-thread-search]').value.trim();var requestThreadId=Number(state.activeThreadId||0),generation=Number(state.threadLoadGeneration||0);state.threadQuery=query;PM.apiGet('messages/thread/'+encodeURIComponent(requestThreadId)+(query?'?q='+encodeURIComponent(query):'')).then(function(data){if(!applyThreadIfCurrent(data,requestThreadId,generation))return;renderThread();renderSidebar()}).catch(function(err){if(!isCurrentThreadRequest(requestThreadId,generation))return;toast('Search failed',err.message||'Unable to search conversation.','danger')})}
        function openDirectModal(){q('[data-msg-direct-modal]').hidden=false;q('[data-msg-user-search]').value='';q('[data-msg-user-results]').innerHTML='<div class="pm-msg-empty-list">Loading PMS users…</div>';PM.apiGet('messages/users/search').then(function(data){renderUserResults(data.users||[])}).catch(function(err){q('[data-msg-user-results]').innerHTML='<div class="pm-msg-empty-list">'+esc(err.message||'Unable to load users.')+'</div>'});setTimeout(function(){q('[data-msg-user-search]').focus()},0)}
        function closeDirectModal(){q('[data-msg-direct-modal]').hidden=true}
        function renderUserResults(users){var box=q('[data-msg-user-results]');box.innerHTML=users.length?users.map(function(u){return '<button class="pm-msg-user-row" type="button" data-msg-start-user="'+u.user_id+'"><span class="pm-msg-avatar">'+esc(initials(u.display_name))+'</span><span class="pm-msg-user-copy"><strong>'+esc(u.display_name||'ERP User')+'</strong><small>'+esc(u.email||'PMS user')+'</small></span><i data-lucide="message-square"></i></button>'}).join(''):'<div class="pm-msg-empty-list">No matching PMS users.</div>';if(PM.initLucide)PM.initLucide()}
        function searchUsers(){var query=q('[data-msg-user-search]').value.trim();PM.apiGet('messages/users/search'+(query?'?q='+encodeURIComponent(query):'')).then(function(data){renderUserResults(data.users||[])}).catch(function(err){q('[data-msg-user-results]').innerHTML='<div class="pm-msg-empty-list">'+esc(err.message||'Search failed.')+'</div>'})}
        root.addEventListener('click',function(e){
            var filter=e.target.closest('[data-msg-sidebar-filter]');if(filter){state.sidebarFilter=filter.getAttribute('data-msg-sidebar-filter')==='unread'?'unread':'all';qa('[data-msg-sidebar-filter]').forEach(function(b){b.classList.toggle('is-active',b===filter)});var menu=filter.closest('details');if(menu)menu.open=false;renderSidebar();return}
            if(e.target.closest('[data-msg-insert-mention]')){var input=q('[data-msg-input]');if(input){input.value=input.value+(input.value&& !/\s$/.test(input.value)?' ':'')+'@';input.focus();input.dispatchEvent(new Event('input',{bubbles:true}))}return}
            if(e.target.closest('[data-msg-emoji-toggle]')){var em=q('[data-msg-emoji-menu]');if(em)em.hidden=!em.hidden;return}
            var emoji=e.target.closest('[data-msg-insert-emoji]');if(emoji){var input=q('[data-msg-input]'),value=emoji.getAttribute('data-msg-insert-emoji')||'';if(input&&value){var start=input.selectionStart||input.value.length,end=input.selectionEnd||start;input.value=input.value.slice(0,start)+value+input.value.slice(end);input.selectionStart=input.selectionEnd=start+value.length;input.focus()}var em=q('[data-msg-emoji-menu]');if(em)em.hidden=true;return}
            if(e.target.closest('[data-msg-pin-view]')){var id=Number(e.target.closest('[data-msg-pin-view]').getAttribute('data-message-id')||0);if(id)focusMessage(id);return}

            if(e.target.closest('[data-msg-confirm-cancel]')||e.target===q('[data-msg-confirm-modal]')){closeConfirm(false);return}
            if(e.target.closest('[data-msg-confirm-accept]')){closeConfirm(true);return}
            var sourceOpen=e.target.closest('[data-msg-source-open]');if(sourceOpen){openSourceWorkspace(sourceOpen.getAttribute('data-source-type')||'',sourceOpen.getAttribute('data-source-id')||'','overview');return}
            var sourceAction=e.target.closest('[data-msg-source-action]');if(sourceAction){openSourceWorkspace(sourceAction.getAttribute('data-source-type')||'',sourceAction.getAttribute('data-source-id')||'',sourceAction.getAttribute('data-msg-source-action')||'overview');return}
            var tab=e.target.closest('[data-msg-tab]');if(tab){setActiveTab(tab.getAttribute('data-msg-tab')||'direct',true);return}
            if(e.target.closest('[data-msg-saved-open]')){closePopupMenus();openSavedModal();return}
            if(e.target.closest('[data-msg-saved-close]')||e.target===q('[data-msg-saved-modal]')){closeSavedModal();return}
            var savedJump=e.target.closest('[data-msg-saved-jump]');if(savedJump){var savedThread=Number(savedJump.getAttribute('data-msg-saved-jump')||0),savedMessage=Number(savedJump.getAttribute('data-message-id')||0);closeSavedModal();openThread(savedThread,true,savedMessage);return}
            var savedRemove=e.target.closest('[data-msg-saved-remove]');if(savedRemove){toggleSavedMessage(savedRemove.getAttribute('data-msg-saved-remove'),true);return}
            if(e.target.closest('[data-msg-reminders-open]')){closePopupMenus();openRemindersModal();return}
            if(e.target.closest('[data-msg-reminders-close]')||e.target===q('[data-msg-reminders-modal]')){closeRemindersModal();return}
            if(e.target.closest('[data-msg-reminder-set-close]')||e.target===q('[data-msg-reminder-set-modal]')){closeReminderSet();return}
            var remind=e.target.closest('[data-msg-remind]');if(remind){closePopupMenus();openReminderSet(remind.getAttribute('data-msg-remind'));return}
            var reminderJump=e.target.closest('[data-msg-reminder-jump]');if(reminderJump){var rt=Number(reminderJump.getAttribute('data-msg-reminder-jump')||0),rm=Number(reminderJump.getAttribute('data-message-id')||0);closeRemindersModal();openThread(rt,true,rm);return}
            var reminderReschedule=e.target.closest('[data-msg-reminder-reschedule]');if(reminderReschedule){var rrThread=Number(reminderReschedule.getAttribute('data-thread-id')||0),rrMessage=Number(reminderReschedule.getAttribute('data-msg-reminder-reschedule')||0);closeRemindersModal();openThread(rrThread,true,rrMessage).then(function(){openReminderSet(rrMessage)});return}
            var reminderCancel=e.target.closest('[data-msg-reminder-cancel]');if(reminderCancel){cancelReminder(reminderCancel.getAttribute('data-msg-reminder-cancel'));return}
            var reminderQuick=e.target.closest('[data-msg-reminder-quick]');if(reminderQuick){q('[data-msg-reminder-at]').value=futureLocal(Number(reminderQuick.getAttribute('data-msg-reminder-quick')||60));return}
            if(e.target.closest('[data-msg-reminder-tomorrow]')){q('[data-msg-reminder-at]').value=tomorrowNine();return}
            if(e.target.closest('[data-msg-scheduled-open]')){closePopupMenus();openScheduledModal();return}
            if(e.target.closest('[data-msg-scheduled-close]')||e.target===q('[data-msg-scheduled-modal]')){closeScheduledModal();return}
            if(e.target.closest('[data-msg-schedule-close]')||e.target===q('[data-msg-schedule-compose-modal]')){closeScheduleCompose();return}
            if(e.target.closest('[data-msg-schedule-open]')){openScheduleCompose(null);return}
            var scheduledJump=e.target.closest('[data-msg-scheduled-jump]');if(scheduledJump){closeScheduledModal();openThread(Number(scheduledJump.getAttribute('data-msg-scheduled-jump')||0),true);return}
            var scheduledEdit=e.target.closest('[data-msg-scheduled-edit]');if(scheduledEdit){var row=null;try{row=JSON.parse(decodeURIComponent(scheduledEdit.getAttribute('data-scheduled-row')||''))}catch(ignore){}if(row){closeScheduledModal();openScheduleCompose(row)}return}
            var scheduledCancel=e.target.closest('[data-msg-scheduled-cancel]');if(scheduledCancel){cancelScheduled(scheduledCancel.getAttribute('data-msg-scheduled-cancel'));return}
            if(e.target.closest('[data-msg-details-toggle]')){setDetails(!state.detailsOpen,true);return}
            if(e.target.closest('[data-msg-details-close]')){setDetails(false,true);return}
            var focus=e.target.closest('[data-msg-focus-message]');if(focus){openThread(state.activeThreadId,false,Number(focus.getAttribute('data-msg-focus-message')||0));return}
            var open=e.target.closest('[data-msg-open-type]');if(open){openSource(open.getAttribute('data-msg-open-type'),Number(open.getAttribute('data-msg-thread-id')||0),Number(open.getAttribute('data-msg-source-id')||0));return}
            if(e.target.closest('[data-msg-refresh]')){closePopupMenus();loadInit(true);return}
            if(e.target.closest('[data-msg-thread-refresh]')){openThread(state.activeThreadId,false);return}
            if(e.target.closest('[data-msg-new-direct]')){setActiveTab('direct',true);openDirectModal();return}
            if(e.target.closest('[data-msg-direct-close]')||e.target===q('[data-msg-direct-modal]')){closeDirectModal();return}
            var su=e.target.closest('[data-msg-start-user]');if(su){PM.apiPost('messages/direct/start',{target_user_id:Number(su.getAttribute('data-msg-start-user')||0)}).then(function(data){closeDirectModal();if(data.direct_threads)state.direct=data.direct_threads;if(data.counts)state.counts=data.counts;setActiveTab('direct',true);renderSidebar();openThread(Number(data.thread_id||0),true)}).catch(function(err){toast('Conversation not started',err.message||'Unable to start direct message.','danger')});return}
            var save=e.target.closest('[data-msg-save]');if(save){toggleSavedMessage(save.getAttribute('data-msg-save'),false);return}
            var pin=e.target.closest('[data-msg-pin]');if(pin){closePopupMenus();togglePinnedMessage(pin.getAttribute('data-msg-pin'));return}
            var reaction=e.target.closest('[data-msg-reaction]');if(reaction){toggleMessageReaction(reaction.getAttribute('data-msg-reaction'),reaction.getAttribute('data-reaction-key'));return}
            var rp=e.target.closest('[data-msg-reply]');if(rp){setReply(rp.getAttribute('data-msg-reply'));return}
            if(e.target.closest('[data-msg-reply-clear]')){clearReply();return}
            var ed=e.target.closest('[data-msg-edit]');if(ed){closePopupMenus();startEdit(ed.getAttribute('data-msg-edit'));return}
            var es=e.target.closest('[data-msg-edit-save]');if(es){saveEdit(es.getAttribute('data-msg-edit-save'));return}
            if(e.target.closest('[data-msg-edit-cancel]')){cancelEdit();return}
            var del=e.target.closest('[data-msg-delete]');if(del){closePopupMenus();deleteMessage(del.getAttribute('data-msg-delete'));return}
            var oc=e.target.closest('[data-msg-open-context]');if(oc){openContextCard(oc);return}
            var lw=e.target.closest('[data-msg-link-work]');if(lw){closePopupMenus();openLinkWork(lw.getAttribute('data-msg-link-work'));return}
            var cw=e.target.closest('[data-msg-convert-work]');if(cw){closePopupMenus();openConvertWork(cw.getAttribute('data-msg-convert-work'));return}
            var ac=e.target.closest('[data-msg-add-comment]');if(ac){closePopupMenus();addMessageToDiscussion(ac.getAttribute('data-msg-add-comment'));return}
            if(e.target.closest('[data-msg-attach]')){q('[data-msg-files]').click();return}
            var fr=e.target.closest('[data-msg-file-remove]');if(fr){state.files.splice(Number(fr.getAttribute('data-msg-file-remove')||0),1);if(!state.files.length){state.filesFailed=false;state.pendingAttachments=null}renderFiles();return}
            var mi=e.target.closest('[data-msg-mention-type]');if(mi){insertMention(mi);return}
            if(e.target.closest('[data-msg-mobile-back]')){root.classList.remove('is-chat-open');setDetails(false);return}
        })
        root.addEventListener('input' ,function(e){if(e.target.matches('[data-msg-sidebar-search]')){state.sidebarQuery=e.target.value.trim();renderSidebar()}if(e.target.matches('[data-msg-user-search]')){clearTimeout(state.userSearchTimer);state.userSearchTimer=setTimeout(searchUsers,220)}if(e.target.matches('[data-msg-thread-search]')){clearTimeout(state.threadSearchTimer);state.threadSearchTimer=setTimeout(searchThread,260)}if(e.target.matches('[data-msg-input]')){e.target.style.height='auto';e.target.style.height=Math.min(112,e.target.scrollHeight)+'px';renderMentionMenu()}})
        q('[data-msg-files]').addEventListener('change',function(e){var incoming=Array.prototype.slice.call(e.target.files||[]);state.files=state.files.concat(incoming).slice(0,5);e.target.value='';renderFiles()});
        q('[data-msg-composer]').addEventListener('submit',function(e){e.preventDefault();send()});
        q('[data-msg-reminder-form]').addEventListener('submit',function(e){e.preventDefault();submitReminder()});
        q('[data-msg-schedule-form]').addEventListener('submit',function(e){e.preventDefault();submitScheduled()});
        q('[data-msg-input]').addEventListener('keydown',function(e){if(e.key==='Enter'&&!e.shiftKey&&!q('[data-msg-mention-menu]').hidden){e.preventDefault();return}if(e.key==='Enter'&&!e.shiftKey){e.preventDefault();send()}if(e.key==='Escape'){q('[data-msg-mention-menu]').hidden=true}});
        var responsiveTimer=null;
        function onWindowResize(){clearTimeout(responsiveTimer);responsiveTimer=setTimeout(function(){if(state.destroyed)return;if(window.innerWidth>760)root.classList.remove('is-chat-open');if(window.innerWidth<=760&&state.detailsOpen)setDetails(false,false)},120)}
        function onVisibilityChange(){if(state.destroyed||document.hidden)return;if(state.activeThreadId)silentRefreshActiveThread();else silentRefreshInit()}
        window.addEventListener('resize',onWindowResize);
        // handlesDeepLink tells the shell not to open the same thread a second
        // time; the bootstrap below already reads every deep-link parameter.
        window.PMSMessagesPage={instance:state,handlesDeepLink:true,openThread:openThread,saveConvertWork:saveConvertWork,saveLinkWork:saveLinkWork,saveMessageComment:saveMessageComment,reload:function(){return loadInit(true)},teardown:teardownMessagesPage};
        function clearWorkspaceOpenParams(){
            if(typeof URL==='undefined'||!window.history||!window.history.replaceState)return;
            var url=new URL(window.location.href);
            url.searchParams.delete('pm_team_id');
            url.searchParams.delete('pm_project_id');
            window.history.replaceState({},'',url.pathname+(url.searchParams.toString()?'?'+url.searchParams.toString():'')+(url.hash||'#messages'));
        }
        loadInit(false).then(function(){
            if(typeof URLSearchParams!=='undefined'){
                var params=new URLSearchParams(window.location.search||'');
                var scope=String(params.get('pm_message_scope')||'').toLowerCase();
                if(['direct','team','project'].indexOf(scope)>=0)setActiveTab(scope,false);
                var threadId=Number(params.get('pm_message_thread_id')||0);
                var messageId=Number(params.get('pm_message_id')||0);
                var teamId=Number(params.get('pm_team_id')||0);
                var projectId=Number(params.get('pm_project_id')||0);
                if(threadId>0)openThread(threadId,false,messageId);
                else if(teamId>0){openSource('team',0,teamId);clearWorkspaceOpenParams()}
                else if(projectId>0){openSource('project',0,projectId);clearWorkspaceOpenParams()}
            }
            startMessagePolling();
        }).catch(function(){
            // A failed first load must not leave the page permanently unpolled.
            startMessagePolling()
        });
        document.addEventListener('visibilitychange',onVisibilityChange);
        if(PM&&typeof PM.registerPageTeardown==='function')PM.registerPageTeardown(teardownMessagesPage);
        else window.addEventListener('pagehide',teardownMessagesPage);
    }());
    </script>
</section>
