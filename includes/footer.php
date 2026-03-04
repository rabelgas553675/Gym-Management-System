  </div><!-- /.content -->
</div><!-- /.main -->

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
document.querySelectorAll('.alert').forEach(a=>{
  setTimeout(()=>{ try{ bootstrap.Alert.getOrCreateInstance(a).close(); }catch(e){} }, 4000);
});
function confirmDelete(form){
  if(confirm('Delete this record? This cannot be undone.')){form.submit();}
  return false;
}
</script>
</body>
</html>
