<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title ?? 'Vibebox') ?> - Vibebox</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <?php require __DIR__ . '/styles.php'; ?>
    <script defer src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    (function(){var t=localStorage.getItem('vibebox-theme')||'dark';document.documentElement.setAttribute('data-theme',t);})();
    </script>
    <script defer>
    document.addEventListener('DOMContentLoaded',function(){
        // Toast
        var tc=document.getElementById('toast-container');
        if(tc){tc.querySelectorAll('.toast-msg').forEach(function(t){setTimeout(function(){if(t.parentNode)t.remove()},4000);});}
        // Theme toggle
        var tb=document.getElementById('theme-toggle');
        if(tb){tb.addEventListener('click',function(){
            var h=document.documentElement;
            var c=h.getAttribute('data-theme')==='light'?'dark':'light';
            h.setAttribute('data-theme',c);localStorage.setItem('vibebox-theme',c);
            tb.innerHTML=c==='light'?'\u2606 Light':'Mode';
        });}
        // Waveform
        document.querySelectorAll('.song-row audio').forEach(function(a){
            var row=a.closest('.song-row');if(!row)return;
            var playCol=row.querySelector('.s-col-play');
            var wave=document.createElement('span');wave.className='waveform';wave.style.display='none';
            wave.innerHTML='<span class="waveform-bar"></span><span class="waveform-bar"></span><span class="waveform-bar"></span><span class="waveform-bar"></span><span class="waveform-bar"></span>';
            if(playCol)playCol.appendChild(wave);
            var sid=row.getAttribute('data-song-id');
            a.addEventListener('play',function(){
                wave.style.display='inline-flex';
                if(sid){var fd=new FormData();fd.append('song_id',sid);fetch('<?= BASE_URL ?>/history/track',{method:'POST',body:fd});}
            });
            a.addEventListener('pause',function(){wave.style.display='none';});
            a.addEventListener('ended',function(){wave.style.display='none';});
        });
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
