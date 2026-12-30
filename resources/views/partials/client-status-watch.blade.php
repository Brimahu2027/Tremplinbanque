<script>
(() => {
  const current = @json(auth()->user()->status);
  const timer = setInterval(async () => {
    try {
      const response = await fetch(@json(route('client.status')), { headers: { Accept: 'application/json' } });
      if (!response.ok) return;
      const { status } = await response.json();
      if (status !== current) { clearInterval(timer); window.location.reload(); }
    } catch (e) { /* nouvel essai */ }
  }, 20000);
})();
</script>
