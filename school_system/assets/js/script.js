$(document).ready(function () {
    
    $('#sidebarCollapse').on('click', function () {
        $('#sidebar').toggleClass('active');
    });

    var path = window.location.href; 
    $('.components a').each(function() {
        if (this.href === path) {
            $(this).addClass('active');
        }
    });

});