/**
 * Quform Accessibility Fix for Screen Readers
 * 
 * This script improves the accessibility of Quform forms by:
 * 1. Adding proper ARIA attributes to all form elements
 * 2. Adding error handling for screen readers
 * 3. Moving focus to the first error field on validation failure
 * 4. Announcing form state changes to screen readers
 */

document.addEventListener('DOMContentLoaded', function() {
  // Function to set up initial ARIA attributes on page load
  function setupInitialAccessibility() {
    // Find all Quform forms on the page
    const forms = document.querySelectorAll('.quform-form');
    
    forms.forEach(function(form) {
      // Add role="form" to the form
      form.setAttribute('role', 'form');
      
      // Set up required fields
      const requiredFields = form.querySelectorAll('.quform-element-required input, .quform-element-required select, .quform-element-required textarea');
      requiredFields.forEach(function(field) {
        field.setAttribute('aria-required', 'true');
      });
      
      // Set up checkboxes and radio buttons with proper roles
      const checkboxGroups = form.querySelectorAll('.quform-input-checkbox');
      checkboxGroups.forEach(function(group) {
        const options = group.querySelectorAll('.quform-options');
        if (options.length > 0) {
          options[0].setAttribute('role', 'group');
          
          // Find all checkboxes within this group
          const checkboxes = options[0].querySelectorAll('input[type="checkbox"]');
          checkboxes.forEach(function(checkbox) {
            // Make sure the checkbox has a label association
            const checkboxLabel = document.querySelector(`label[for="${checkbox.id}"]`);
            if (checkboxLabel) {
              // If the label doesn't have an ID, give it one
              if (!checkboxLabel.id) {
                checkboxLabel.id = `label_for_${checkbox.id}`;
                checkbox.setAttribute('aria-labelledby', checkboxLabel.id);
              }
            }
          });
        }
      });
      
      // Set up the submit button with proper role
      const submitButtons = form.querySelectorAll('.quform-submit');
      submitButtons.forEach(function(button) {
        button.setAttribute('role', 'button');
      });
    });
    
    // Create a status area for screen readers if it doesn't exist yet
    if (!document.getElementById('quform-screen-reader-status')) {
      const statusArea = document.createElement('div');
      statusArea.id = 'quform-screen-reader-status';
      statusArea.className = 'sr-only';
      statusArea.setAttribute('aria-live', 'assertive');
      statusArea.setAttribute('role', 'status');
      document.body.appendChild(statusArea);
    }
  }
  
  // Function to enhance error handling for screen readers
  function enhanceErrorHandling() {
    // Find all error message elements
    const errorElements = document.querySelectorAll('.quform-error');
    let firstErrorField = null;
    let firstErrorMessage = '';
    let firstErrorLabel = '';
    
    // Loop through each error element and enhance it
    errorElements.forEach(function(errorElement) {
      // Make sure the error element has the role="alert" attribute
      errorElement.setAttribute('role', 'alert');
      
      // Find the related input field
      const inputContainer = errorElement.closest('.quform-inner');
      if (inputContainer) {
        const inputField = inputContainer.querySelector('input, select, textarea');
        const errorText = errorElement.querySelector('.quform-error-text');
        
        if (inputField && errorText) {
          // Generate a unique ID for the error message
          const errorId = 'error-for-' + inputField.id;
          errorText.id = errorId;
          
          // Mark the field as invalid
          inputField.setAttribute('aria-invalid', 'true');
          
          // Connect the input to its error message
          inputField.setAttribute('aria-describedby', errorId);
          
          // Find the field's label text
          const labelElement = document.querySelector(`label[for="${inputField.id}"]`);
          let labelText = '';
          
          if (labelElement) {
            // Get just the text without the (required) text
            labelText = labelElement.textContent.replace(/\(required\)/g, '').trim();
          } else {
            // Try to find a label element that's a parent/ancestor of the current element
            const fieldContainer = inputField.closest('.quform-element');
            if (fieldContainer) {
              const parentLabel = fieldContainer.querySelector('.quform-label-text');
              if (parentLabel) {
                labelText = parentLabel.textContent.replace(/\(required\)/g, '').trim();
              }
            }
          }
          
          // Store the first error field for focus
          if (!firstErrorField) {
            firstErrorField = inputField;
            firstErrorMessage = errorText.textContent;
            firstErrorLabel = labelText;
          }
        }
      }
    });
    
    // If there's at least one error, focus on the first error field and announce
    if (firstErrorField) {
      // Get the status area
      const statusArea = document.getElementById('quform-screen-reader-status');
      
      if (statusArea) {
        // Create a useful error message including the field label
        const errorAnnouncement = `Form submission failed. ${firstErrorLabel} field ${firstErrorMessage.toLowerCase()}. Please correct and try again.`;
        
        // Update the status area with the error message
        statusArea.textContent = errorAnnouncement;
      }
      
      // Focus on the first error field after a short delay to ensure screen readers catch the announcement
      setTimeout(function() {
        firstErrorField.focus();
      }, 100);
    }
  }
  
  // Function to handle form submission
  function handleFormSubmission(event) {
    // Clear any previous error indicators
    document.querySelectorAll('[aria-invalid="true"]').forEach(field => {
      field.setAttribute('aria-invalid', 'false');
    });
    
    // Update status area
    const statusArea = document.getElementById('quform-screen-reader-status');
    if (statusArea) {
      statusArea.textContent = 'Form is being submitted, please wait...';
    }
    
    // The actual validation will happen via Quform's own handlers
  }
  
  // Watch for Quform's error class being added to the DOM
  const formErrorObserver = new MutationObserver(function(mutations) {
    let errorsFound = false;
    
    mutations.forEach(function(mutation) {
      // If new nodes are added
      if (mutation.addedNodes && mutation.addedNodes.length > 0) {
        // Check if any of the added nodes are error elements or contain error elements
        for (let i = 0; i < mutation.addedNodes.length; i++) {
          const node = mutation.addedNodes[i];
          // If it's an element node
          if (node.nodeType === 1) {
            // Either it is an error element or contains error elements
            if (node.classList && node.classList.contains('quform-error') || 
                node.querySelector && node.querySelector('.quform-error')) {
              errorsFound = true;
              break;
            }
          }
        }
      }
      
      // Also check for attribute changes that make error elements visible
      if (mutation.type === 'attributes' && 
          mutation.attributeName === 'style' && 
          mutation.target.classList && 
          mutation.target.classList.contains('quform-error') &&
          mutation.target.style.display === 'block') {
        errorsFound = true;
      }
    });
    
    if (errorsFound) {
      // Wait a tiny bit to ensure all errors are in the DOM
      setTimeout(enhanceErrorHandling, 50);
    }
  });
  
  // Configure and start the observer
  formErrorObserver.observe(document.body, {
    childList: true,
    subtree: true,
    attributes: true,
    attributeFilter: ['style'],
    attributeOldValue: true
  });
  
  // Add form submission listeners to all Quform forms
  document.querySelectorAll('.quform-form').forEach(function(form) {
    form.addEventListener('submit', handleFormSubmission);
  });
  
  // Run initialization to set up proper ARIA attributes on page load
  setupInitialAccessibility();
  
  // Also run error handling in case there are already errors on the page
  enhanceErrorHandling();
  
  // Listen for the quform:submitted event which Quform triggers on successful submission
  document.addEventListener('quform:submitted', function(e) {
    const statusArea = document.getElementById('quform-screen-reader-status');
    if (statusArea) {
      statusArea.textContent = 'Form submitted successfully! Thank you.';
    }
  });
});

