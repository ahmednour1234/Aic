<script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
<script>
    console.log('SortableJS loaded successfully');
    window.SortableLoaded = true;
    
    // Fix jQuery dependency if needed
    if (typeof jQuery === 'undefined') {
        window.jQuery = window.$ = function() { return {}; };
    }
    
    // Fix PhpDebugBar dependency if needed
    if (typeof PhpDebugBar === 'undefined') {
        window.PhpDebugBar = { 
            addMessage: function() {},
            log: function() {}
        };
    }
</script>
