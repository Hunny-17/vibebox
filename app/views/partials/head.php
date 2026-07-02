<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <link rel="manifest" href="<?= BASE_URL ?>/manifest.json">
    <meta name="theme-color" content="#8b5cf6">
    <title><?= htmlspecialchars($title ?? 'Vibebox') ?> - Vibebox</title>
    <link href="<?= BASE_URL ?>/assets/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php require __DIR__ . '/styles.php'; ?>
    <script>var BASE_URL = '<?= BASE_URL ?>'; var CSRF_TOKEN = '<?= $_SESSION['_csrf_token'] ?? '' ?>';</script>
    <script>
    function initTooltips() {
        [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]')).map(function(el){ return new bootstrap.Tooltip(el); });
    }
    function confirmModal(msg, cb) {
        var el = document.getElementById('confirmModal');
        if (!el) return;
        document.getElementById('confirmBody').textContent = msg;
        var btn = document.getElementById('confirmBtn');
        var newBtn = btn.cloneNode(true);
        btn.parentNode.replaceChild(newBtn, btn);
        newBtn.addEventListener('click', function() {
            var modal = bootstrap.Modal.getInstance(el);
            if (modal) modal.hide();
            if (cb) cb();
        });
        var modal = new bootstrap.Modal(el);
        modal.show();
    }
    </script>
    <script defer src="<?= BASE_URL ?>/assets/js/player.js"></script>
    <script src="<?= BASE_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){var t=localStorage.getItem('vibebox-theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();
    </script>
    <script defer src="<?= BASE_URL ?>/assets/js/context-menu.js"></script>
    <script defer>
    function setupToast(t){t.addEventListener('click',function(){if(!t.classList.contains('dismissed')){t.classList.add('dismissed');}});t.addEventListener('animationend',function(e){if(e.animationName==='toastOut'&&t.parentNode)t.remove();});}
    document.addEventListener('DOMContentLoaded',function(){
        // Bootstrap tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(el){ return new bootstrap.Tooltip(el); });
        // Toast
        var tc=document.getElementById('toast-container');
        if(tc){tc.querySelectorAll('.toast-msg').forEach(function(t){setupToast(t);});}
        // Theme toggle
        var tb=document.getElementById('theme-toggle');
        if(tb){tb.addEventListener('click',function(){
            var h=document.documentElement;
            var c=h.getAttribute('data-theme')==='light'?'dark':'light';
            h.setAttribute('data-theme',c);localStorage.setItem('vibebox-theme',c);
            tb.innerHTML=c==='light'?'\u2606 Light':'Mode';
        });}
        // Service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register(BASE_URL + '/sw.js');
        }
        // Skeleton hide
        var sk=document.getElementById('skeleton');
        if(sk){sk.style.display='none';}
        // Form validation
        document.querySelectorAll('form[data-validate]').forEach(function(f){
            f.addEventListener('submit',function(e){
                var valid=true;
                f.querySelectorAll('[data-validate-msg]').forEach(function(inp){
                    var msg=document.getElementById(inp.getAttribute('data-validate-msg'));
                    if(!msg)return;
                    if(!inp.checkValidity()){msg.textContent=inp.validationMessage;msg.classList.add('visible');inp.classList.add('error');valid=false;}
                    else{msg.classList.remove('visible');inp.classList.remove('error');}
                });
                var pw=f.querySelector('#password');var pw2=f.querySelector('#password_confirm');
                if(pw&&pw2&&pw.value!==pw2.value){
                    var msg2=document.getElementById(pw2.getAttribute('data-validate-msg'));
                    if(msg2){msg2.textContent='Passwords do not match';msg2.classList.add('visible');pw2.classList.add('error');}
                    valid=false;
                }
                if(!valid)e.preventDefault();
            });
            f.querySelectorAll('#password_confirm').forEach(function(el){
                el.addEventListener('input',function(){
                    var pw=document.getElementById('password');
                    var msg=document.getElementById(el.getAttribute('data-validate-msg'));
                    if(pw&&msg&&el.value!==pw.value){msg.textContent='Passwords do not match';msg.classList.add('visible');el.classList.add('error');}
                    else if(msg){msg.classList.remove('visible');el.classList.remove('error');}
                });
            });
        });
    });
    </script>
</head>
