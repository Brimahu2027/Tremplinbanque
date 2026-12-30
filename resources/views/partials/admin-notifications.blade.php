<div id="tb-toast" role="status" hidden style="position:fixed;right:16px;bottom:16px;z-index:50;background:#06283d;color:#fff;padding:14px 18px;border-radius:6px;max-width:320px">
  <span id="tb-toast-text"></span>
  <a href="{{ route('admin.registration-documents') }}" style="color:#7ee2c0;font-weight:700">Voir</a>
</div>
<script>
(() => {
  const url = @json(route('admin.notifications'));
  const key = 'tb-seen-{{ substr(hash('sha256', csrf_token()), 0, 16) }}';
  const toast = document.getElementById('tb-toast');
  let audio = null, soundPending = false;

  const beep = () => {
    audio ||= new AudioContext();
    if (audio.state !== 'running') { soundPending = true; return; }
    soundPending = false;
    [0, 0.22].forEach((delay, i) => {
      const osc = audio.createOscillator(), gain = audio.createGain(), t = audio.currentTime + delay;
      osc.frequency.value = i ? 1175 : 880;
      gain.gain.setValueAtTime(0.25, t);
      gain.gain.exponentialRampToValueAtTime(0.001, t + 0.2);
      osc.connect(gain).connect(audio.destination);
      osc.start(t);
      osc.stop(t + 0.2);
    });
  };
  // Les navigateurs peuvent bloquer le son avant le premier clic ou la première touche.
  ['pointerdown', 'keydown'].forEach((type) => document.addEventListener(type, async () => {
    audio ||= new AudioContext();
    await audio.resume();
    if (soundPending) beep();
  }));

  const check = async () => {
    try {
      const response = await fetch(url, { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const { count, latest } = await response.json();
      document.querySelectorAll('[data-review-badge]').forEach((el) => { el.textContent = count; el.hidden = count === 0; });
      const seen = sessionStorage.getItem(key) || '';
      if (count > 0 && latest > seen) {
        sessionStorage.setItem(key, latest);
        document.getElementById('tb-toast-text').textContent = count + ' demande(s) en attente de validation.';
        toast.hidden = false;
        beep();
      }
      if (count === 0) toast.hidden = true;
    } catch (e) { /* nouvel essai au prochain passage */ }
  };
  check();
  setInterval(check, 15000);
})();
</script>
