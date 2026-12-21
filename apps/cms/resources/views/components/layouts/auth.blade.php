<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="color-scheme" content="light dark">
<meta name="robots" content="noindex, nofollow">
<title>{{ $title ?? 'Gigastack Technology CMS' }}</title>
<script>(function(){var r=document.documentElement,t;try{t=localStorage.getItem("gigastack-technology-theme")}catch(e){}if(t!=="light"&&t!=="dark"){t=window.matchMedia&&matchMedia("(prefers-color-scheme: dark)").matches?"dark":"light"}r.setAttribute("data-theme",t)})();</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
@vite('resources/css/auth.css')
</head>
<body>
{{ $slot }}
<script>
(function(){var K="gigastack-technology-theme",r=document.documentElement,mq=window.matchMedia?matchMedia("(prefers-color-scheme: dark)"):null;
function stored(){try{return localStorage.getItem(K)}catch(e){return null}}
function apply(t){r.setAttribute("data-theme",t);var d=t==="dark";document.querySelectorAll("[data-theme-toggle]").forEach(function(b){b.setAttribute("aria-pressed",d?"true":"false");b.setAttribute("aria-label",d?"Switch to light mode":"Switch to dark mode")})}
apply(r.getAttribute("data-theme")==="dark"?"dark":"light");
document.addEventListener("click",function(e){var b=e.target.closest("[data-theme-toggle]");if(!b)return;var t=r.getAttribute("data-theme")==="dark"?"light":"dark";try{localStorage.setItem(K,t)}catch(x){}apply(t)});
if(mq&&mq.addEventListener)mq.addEventListener("change",function(e){if(!stored())apply(e.matches?"dark":"light")})})();
</script>
</body>
</html>
