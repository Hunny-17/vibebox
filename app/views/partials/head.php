<?php require_once __DIR__ . '/../../../core/Validator.php'; ?>
<?php require_once __DIR__ . '/signature_icons.php'; ?>
<!DOCTYPE html>
<html lang="en" data-signature-account="<?= (int)($_SESSION['user_id'] ?? 0) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta http-equiv="X-Content-Type-Options" content="nosniff">
    <meta name="referrer" content="strict-origin-when-cross-origin">
    <link rel="manifest" href="<?= ASSET_URL ?>/manifest.json" crossorigin="use-credentials">
    <meta name="theme-color" content="#8b5cf6">
    <title><?= htmlspecialchars($title ?? 'Vibebox') ?> - Vibebox</title>
    <link href="<?= ASSET_URL ?>/assets/css/bootstrap.min.css?v=3" rel="stylesheet">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/style.css?v=12" data-player-styles>
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/listening.css?v=2">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/smart-library.css?v=1">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/vibe-intelligence.css?v=1">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/discovery.css?v=1">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/intelligent-search.css?v=1">
    <?php require __DIR__ . '/styles.php'; ?>
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/desktop.css?v=20260719-6" media="(min-width: 768px)">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/design-refinement.css?v=1">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/bright-signature.css?v=1">
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/mobile.css?v=25" media="(max-width: 767.98px)">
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
    <script src="<?= ASSET_URL ?>/assets/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){var t=localStorage.getItem('vibebox-theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();
    </script>
    <script defer src="<?= ASSET_URL ?>/assets/js/offline.js?v=2"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/player-extras.js?v=3"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/player-engine.js?v=7"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/player-motion.js?v=3"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/player-queue.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/player-experience.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/playback-data.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/player.js?v=25"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/context-menu.js?v=12"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/navigation.js?v=17"></script>
    <link rel="stylesheet" href="<?= ASSET_URL ?>/assets/css/social.css?v=1">
    <script defer src="<?= ASSET_URL ?>/assets/js/social.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/vibe-intelligence.js?v=4"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/discovery.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/bright-signature.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/intelligent-search.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/smart-library.js?v=1"></script>
    <script defer src="<?= ASSET_URL ?>/assets/js/listening.js?v=1"></script>
    <script defer>
    function setupToast(t){t.addEventListener('click',function(){if(!t.classList.contains('dismissed')){t.classList.add('dismissed');}});t.addEventListener('animationend',function(e){if(e.animationName==='toastOut'&&t.parentNode)t.remove();});}
    document.addEventListener('DOMContentLoaded',function(){
        // Bootstrap tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
        tooltipTriggerList.map(function(el){ return new bootstrap.Tooltip(el); });
        // Toast
        var tc=document.getElementById('toast-container');
        if(tc){tc.querySelectorAll('.toast-msg').forEach(function(t){setupToast(t);});}
        // Service worker
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('<?= BASE_URL ?>/sw.js', { updateViaCache: 'none' }).catch(function() {});
        }
        // Skeleton hide
        var sk=document.getElementById('skeleton');
        if(sk){sk.style.display='none';}
        // Form validation
        document.querySelectorAll('form[data-validate]').forEach(function(f){
            f.addEventListener('submit',function(e){
                var valid=true;var firstInvalid=null;
                f.querySelectorAll('[data-validate-msg]').forEach(function(inp){
                    var msg=document.getElementById(inp.getAttribute('data-validate-msg'));
                    if(!msg)return;
                    if(!inp.checkValidity()){msg.textContent=inp.validationMessage;msg.classList.add('visible');inp.classList.add('error');inp.setAttribute('aria-invalid','true');if(!firstInvalid)firstInvalid=inp;valid=false;}
                    else{msg.textContent='';msg.classList.remove('visible');inp.classList.remove('error');inp.removeAttribute('aria-invalid');}
                });
                var pw=f.querySelector('#password');var pw2=f.querySelector('#password_confirm');
                if(pw&&pw2&&pw.value!==pw2.value){
                    var msg2=document.getElementById(pw2.getAttribute('data-validate-msg'));
                    if(msg2){msg2.textContent='Passwords do not match.';msg2.classList.add('visible');pw2.classList.add('error');pw2.setAttribute('aria-invalid','true');if(!firstInvalid)firstInvalid=pw2;}
                    valid=false;
                }
                if(!valid){e.preventDefault();if(firstInvalid)firstInvalid.focus();}
            });
            f.querySelectorAll('[data-validate-msg]').forEach(function(el){
                el.addEventListener('input',function(){
                    var fieldMsg=document.getElementById(el.getAttribute('data-validate-msg'));
                    if(fieldMsg&&el.checkValidity()){fieldMsg.textContent='';fieldMsg.classList.remove('visible');el.classList.remove('error');el.removeAttribute('aria-invalid');}
                });
            });
            f.querySelectorAll('#password_confirm').forEach(function(el){
                el.addEventListener('input',function(){
                    var pw=document.getElementById('password');
                    var msg=document.getElementById(el.getAttribute('data-validate-msg'));
                    if(pw&&msg&&el.value!==pw.value){msg.textContent='Passwords do not match.';msg.classList.add('visible');el.classList.add('error');el.setAttribute('aria-invalid','true');}
                    else if(msg){msg.textContent='';msg.classList.remove('visible');el.classList.remove('error');el.removeAttribute('aria-invalid');}
                });
            });
        });
        document.querySelectorAll('[data-password-toggle]').forEach(function(button){
            var input=document.getElementById(button.getAttribute('data-password-toggle'));
            if(!input)return;
            button.addEventListener('click',function(){
                var show=input.type==='password';
                input.type=show?'text':'password';
                button.setAttribute('aria-pressed',show?'true':'false');
                button.setAttribute('aria-label',show?'Hide password':'Show password');
                input.focus();
            });
        });
    });
    </script>
</head>
