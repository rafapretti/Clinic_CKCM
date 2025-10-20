<script>
// Override print functionality to only print active tab
(function() {
    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initPrintHandler);
    } else {
        initPrintHandler();
    }
    
    function initPrintHandler() {
        // Override all print button clicks
        document.addEventListener('click', function(e) {
            // Check if it's a print button
            if (e.target && (e.target.id === 'print-report-btn' || e.target.closest('#print-report-btn'))) {
                e.preventDefault();
                e.stopPropagation();
                
                // Find which tab is active
                let activeTabId = null;
                document.querySelectorAll('.tab-content').forEach(tab => {
                    if (tab.style.display === 'block') {
                        activeTabId = tab.id;
                    }
                });
                
                // Get all print sections
                const printSections = document.querySelectorAll('.print-document .print-section');
                
                // Hide all sections first
                printSections.forEach(section => {
                    section.style.cssText = section.style.cssText + '; display: none !important;';
                });
                
                // Show only the relevant section based on active tab
                let sectionIndex = -1;
                switch(activeTabId) {
                    case 'tab-meds':
                        sectionIndex = 0; // Medicine Usage section
                        break;
                    case 'tab-visits':
                        sectionIndex = 1; // Clinic Visits section
                        break;
                    case 'tab-incidents':
                        sectionIndex = 2; // Incident Reports section
                        break;
                    case 'tab-medicine-requests':
                        sectionIndex = 3; // Medicine Requests section
                        break;
                }
                
                if (sectionIndex >= 0 && printSections[sectionIndex]) {
                    printSections[sectionIndex].style.cssText = printSections[sectionIndex].style.cssText.replace('display: none !important;', '');
                }
                
                // Update the print document title
                const tabNames = {
                    'tab-meds': 'Medicine Usage',
                    'tab-visits': 'Clinic Visits',
                    'tab-incidents': 'Incident Reports',
                    'tab-medicine-requests': 'Medicine Requests'
                };
                
                const printTitle = document.querySelector('.print-document .print-title');
                if (printTitle) {
                    printTitle.textContent = (tabNames[activeTabId] || 'Monthly Clinic') + ' Report';
                }
                
                // Trigger print
                window.print();
                
                // Restore all sections after printing (with delay to ensure print dialog has opened)
                setTimeout(function() {
                    printSections.forEach(section => {
                        section.style.cssText = section.style.cssText.replace('display: none !important;', '');
                    });
                }, 500);
                
                return false;
            }
        }, true); // Use capture phase to intercept before other handlers
    }
})();
</script>
