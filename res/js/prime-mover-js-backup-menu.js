(function ($) {
	$(function(){
		PrimeMoverBackups.initialize();
		PrimeMoverBackups.deleteBackups();	
		PrimeMoverBackups.copyURLToClipBoard();
		PrimeMoverBackups.cleanUpUrlAfterBackupRefresh();
    });
    var PrimeMoverBackups = {
    	cleanUpUrlAfterBackupRefresh: function() {
    		$(window).load(function () {
    			if (PrimeMoverBackups.maybeCleanUpUrl()) {
    				console.log('i run');
        		    window.history.replaceState({}, "Title", prime_mover_js_backups_renderer.backup_menu_url);   				
    			}    			  
    		});
    	},
    	/**
    	 * Maybe clean up URL
    	 */
    	maybeCleanUpUrl: function() {
    		var field = 'prime_mover_refresh_backups';
    		var url = window.location.href;
    		if(url.indexOf('?' + field + '=') != -1)
    		    return true;
    		else if(url.indexOf('&' + field + '=') != -1)
    		    return true;
    		return false  		
    	},
    	/**
    	* Initialize
    	*/
        initialize: function() {
        	$('body').on('click','.js-prime-mover-clear-site', function(e){     			
    		    $('.js-prime-mover-site-selector').val('');	         	
    		});  
        	
        	$(".js-prime-mover-site-selector").change(function() {
        		   $(this).closest("form").submit();
            });
        },
    	/**
    	 * Delete backups handler
    	 */
    	deleteBackups: function() {
    		var deleteZipFileselector = '#doaction, #doaction2';    		
    		$('body').on('click',deleteZipFileselector, function(e){     			
    			var deleteval = $('#bulk-action-selector-top').val();
    			if ('-1' === deleteval) {
    				deleteval = $('#bulk-action-selector-bottom').val();
    			}
                if ( 'delete' !== deleteval) {
                	return;
                }                
                if ( 0 === $("input[name='prime_mover_backup[]']:checkbox:checked").length) {
                   return;
                }                
                e.preventDefault();                
    			var dialog_selector = "#js-prime-mover-confirm-backups-delete";
    			var msg = prime_mover_js_backups_renderer.deleteBackupFileWarning;    			
    			
            	$(dialog_selector + " span").html(msg);           	
            	PrimeMoverBackups.showDeleteDialog(dialog_selector);            	
    		});    		
    	},
    	/**
    	 * Delete dialog handler
    	 */
    	showDeleteDialog: function(dialog_selector) {                           			
            $(dialog_selector).dialog({
	            resizable: false,
	            height: "auto",	            
	            minWidth: 320,
	            maxWidth: 600,
	            modal: true,
	            fluid: true,
				buttons: [
				    {
				      text: prime_mover_js_backups_renderer.deletebutton,				      
				      click: function() {				    	  	
				    	  $('#prime_mover_backups-filter').submit();
					  }
				    },
				    {
					 text: prime_mover_js_backups_renderer.cancelbutton,					 
					 click: function() {							 
						 $( this ).dialog( "close" );						 
					 }
					},				    
				 ],
	          });
            PrimeMoverBackups.handle_responsive_dialog();
    	},
    	/**
		 * Fluid Dialog handler
		 */
		fluidDialog: function() {            
			var $visible = $(".ui-dialog:visible");        	    
			$visible.each(function () {
				var $this = $(this);
				var dialog = $this.find(".ui-dialog-content").data("ui-dialog");        	        
				if (dialog.options.fluid) {
					var wWidth = $(window).width();        	            
					if (wWidth < (parseInt(dialog.options.maxWidth) + 50))  {        	                
						$this.css("max-width", "90%");
					} else {        	        	
						var adjusted_width = 0.9 * parseInt(dialog.options.maxWidth);                	
						$this.css("max-width", adjusted_width + "px");
					}        	            
					dialog.option("position", dialog.options.position);
				}
			});       	
		},
		/**
		 * Copy to clipboard
		 */
		copyURLToClipBoard: function() {
    		var clipboard = new ClipboardJS('.js-prime-mover-copy-clipboard-menu');    		
    		
    		clipboard.on('success', function(e) {
    			var target_id = $(e.trigger).attr('data-clipboard-id'); 
    			$('#' + target_id).fadeIn('fast').delay(3000).fadeOut();
    		});
    	},
		/**
		 * Handle responsive dialog
		 */
		handle_responsive_dialog: function() {
			$(window).resize(function () {
				PrimeMoverBackups.fluidDialog();
			});
			PrimeMoverBackups.fluidDialog();        	
		}   	
    };
}(jQuery));
