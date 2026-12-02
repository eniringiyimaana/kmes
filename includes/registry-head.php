<?php
// Registry styles in KYEDI brand. Expects nothing (pure CSS).
?>
<style>
.registry-section{--ky-forest:#0b3d7b;--ky-deep:#072e5e;--ky-leaf:#0a8a3d;--ky-gold:#e67a0c;--ky-ink:#10294a;--ky-paper:#fffdf8;--ky-line:#d9ded7}
.registry-hero{background:linear-gradient(150deg,var(--ky-deep) 0%,var(--ky-forest) 55%,#0a5533 130%);color:#fff;padding:56px 0 60px;position:relative;overflow:hidden}
.registry-hero::after{content:"";position:absolute;width:420px;height:420px;right:-140px;top:-160px;border:1px solid rgba(230,122,12,.35);border-radius:50%}
.registry-eyebrow{display:inline-block;background:rgba(230,122,12,.16);border:1px solid rgba(230,122,12,.55);color:#fbbf24;font-size:.76rem;font-weight:800;letter-spacing:.06em;text-transform:uppercase;padding:6px 14px;border-radius:999px;margin-bottom:18px}
.registry-hero h2{font-family:Georgia,"Times New Roman",serif;font-size:clamp(1.9rem,4.5vw,3rem);font-weight:700;line-height:1.12;margin:0 0 14px;color:#fff;letter-spacing:-.02em}
.registry-hero p.lead{color:#d6e2f2;max-width:660px;font-size:1.02rem;line-height:1.65}
.registry-hero p.lead strong{color:#fff}
.registry-path{display:flex;flex-wrap:wrap;align-items:center;gap:8px;margin-top:22px;font-size:.82rem;font-weight:700;color:#fbbf24}
.registry-path .step{background:rgba(255,255,255,.08);border:1px solid rgba(255,255,255,.16);color:#fff;padding:7px 13px;border-radius:999px}
.registry-path .arrow{color:rgba(255,255,255,.5)}
.registry-badges{display:flex;flex-wrap:wrap;gap:18px;margin-top:18px;padding-top:16px;border-top:1px solid rgba(255,255,255,.14);font-size:.84rem;color:#d6e2f2}
.registry-badges span{display:inline-flex;align-items:center;gap:7px}
.registry-badges svg{width:16px;height:16px;stroke:var(--ky-gold)}
.registry-tools{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:14px;margin:34px 0 18px}
.registry-search{display:flex;align-items:center;gap:9px;background:#fff;border:1px solid var(--ky-line);border-radius:12px;padding:10px 16px;min-width:min(420px,100%)}
.registry-search svg{width:17px;height:17px;stroke:#8a97a8;flex-shrink:0}
.registry-search input{border:0;outline:0;width:100%;font-size:.9rem;color:var(--ky-ink);background:transparent}
.registry-count{font-size:.82rem;color:#5c6e7d;font-family:ui-monospace,monospace}
.registry-meaning{display:grid;gap:12px;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));margin-bottom:22px}
.registry-meaning .m{background:#fff;border:1px solid var(--ky-line);border-left:5px solid var(--ky-forest);border-radius:12px;padding:12px 14px;font-size:.8rem;color:#5c6e7d;line-height:1.5}
.registry-meaning .m strong{display:block;color:var(--ky-ink);font-size:.85rem;margin-bottom:2px}
.registry-tabs{display:flex;flex-wrap:wrap;gap:4px;background:#e9ede9;border-radius:14px;padding:6px;margin-bottom:26px}
.registry-tabs a{padding:9px 18px;border-radius:10px;font-size:.86rem;font-weight:600;color:#41556a;text-decoration:none;border-left:4px solid transparent}
.registry-tabs a.active{background:#fff;color:var(--ky-ink);box-shadow:0 1px 3px rgba(11,61,123,.14)}
.registry-grid{display:grid;gap:22px;grid-template-columns:repeat(auto-fill,minmax(300px,1fr))}
.registry-card{background:#fff;border:1px solid #e5e9f0;border-top:6px solid var(--ky-forest);border-radius:16px;padding:22px;display:flex;flex-direction:column;box-shadow:0 1px 2px rgba(16,41,74,.05)}
.registry-card-top{display:flex;align-items:center;justify-content:space-between;gap:10px;margin-bottom:12px}
.registry-cat{font-size:.68rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;padding:5px 10px;border-radius:7px;white-space:nowrap}
.registry-file{background:#fffdf8;border:1px solid #f3d9ae;color:#9a5b08;font-size:.68rem;font-weight:700;padding:5px 10px;border-radius:7px;white-space:nowrap}
.registry-code{font-family:ui-monospace,monospace;font-size:.72rem;color:#8a97a8;margin-bottom:6px}
.registry-card h3{font-size:1.02rem;font-weight:800;color:var(--ky-ink);line-height:1.4;margin:0 0 9px}
.registry-card>p{font-size:.86rem;color:#41556a;line-height:1.6;margin:0 0 14px}
.registry-prov{background:#f7f4ec;border:1px solid #ece5d3;border-radius:12px;padding:13px 15px;margin-bottom:16px}
.registry-prov p{font-size:.68rem;font-weight:800;letter-spacing:.06em;color:#8a7a55;margin:0 0 8px}
.registry-prov li{list-style:none;font-size:.8rem;color:#41556a;display:flex;gap:8px;margin-bottom:6px;line-height:1.5}
.registry-prov ul{margin:0;padding:0}
.registry-prov svg{width:14px;height:14px;stroke:var(--ky-leaf);flex-shrink:0;margin-top:3px}
.registry-meta{display:flex;align-items:center;justify-content:space-between;font-size:.79rem;color:#5c6e7d;margin-bottom:14px}
.registry-actions{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:auto}
.registry-btn{display:inline-flex;align-items:center;justify-content:center;gap:7px;padding:11px;border-radius:999px;font-size:.85rem;font-weight:700;text-decoration:none;transition:transform .15s ease}
.registry-btn:hover{transform:translateY(-1px)}
.registry-extract-btn{background:var(--ky-forest);color:#fff}
.registry-download{background:var(--ky-gold);color:#fff}
.registry-download.disabled{background:#e2e8f0;color:#94a3b8;pointer-events:none}
.registry-empty{background:#fff;border:1px dashed #c9b98a;border-radius:16px;padding:44px;text-align:center;color:#5c6e7d}
.registry-inspect{background:var(--ky-deep);color:#d6e2f2;border-radius:20px;padding:30px;margin-top:36px;border-top:6px solid var(--ky-gold)}
.registry-inspect h2{color:#fff;font-size:1.15rem;margin:0 0 12px}
.registry-inspect pre{white-space:pre-wrap;font-size:.86rem;line-height:1.7;color:#d6e2f2;background:rgba(255,255,255,.05);border:1px solid rgba(255,255,255,.12);border-radius:12px;padding:18px;margin:0}
</style>
