<style>
@media screen and (max-width:600px){
  main, section, div { min-width:0; }
  div:has(> table) { max-width:100%; overflow-x:auto; }
}
</style>
<script>
window.addEventListener('load', function () {
  if (window.innerWidth > 600) return;
  function fix() {
    document.querySelectorAll('body *').forEach(function (el) {
      if (/^₱[\d,]+(\.\d{1,2})?$/.test(el.textContent.replace(/\s/g, ''))) {
        el.style.setProperty('white-space', 'nowrap', 'important');
        el.style.setProperty('font-size', '16px', 'important');
      }
    });
  }
  fix();
  setTimeout(fix, 1500);
});
</script>
