</div>
</div>
</div>

</div>
<script type="text/javascript" src="dhcp.js?random=session_id();"></script>
<?php $searchValue = $this->getStorageValue('SearchValue'); ?>

<?php if(!empty($searchValue)){ ?>
<script>

        function callDatatableSearch() {
            forcedSearch = true;
            const searchValue = "<?php echo $searchValue; ?>";
            dt.search(searchValue).draw();
        }

</script>
<?php } ?>

</body>
</html>


