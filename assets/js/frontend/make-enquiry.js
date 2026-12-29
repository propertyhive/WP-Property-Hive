jQuery( function($){

    // Keep each enquiry form independent, including while its CAPTCHA is pending.
    jQuery('body').on('submit', 'form[name=\'ph_property_enquiry\']', function()
    {
        var form_obj = jQuery(this);
        if ( form_obj.data('ph-enquiry-submitting') )
        {
            return false;
        }

        form_obj.data('ph-enquiry-submitting', true);
        form_obj.removeClass('is-success').addClass('is-submitting').attr('aria-busy', 'true');
        form_obj.find('#enquirySuccess, #enquiryError').stop(true, true).hide();
        form_obj.find('#enquiryValidation').stop(true, true).hide().text(propertyhive_make_property_enquiry_params.default_validation_error_message);

        // Restore only controls that this submission disabled.
        var submit_controls = form_obj.find(':submit, input[type="image"]').filter(':enabled');
        form_obj.data('ph-enquiry-submit-controls', submit_controls);
        submit_controls.prop('disabled', true);

        function submission_failed()
        {
            ph_finish_property_enquiry(form_obj);
            form_obj.find('#enquiryError').fadeIn();
        }

        try
        {
            if ( propertyhive_make_property_enquiry_params.captcha_service == 'recaptcha-v3' && typeof grecaptcha !== 'undefined' )
            {
                grecaptcha.execute(propertyhive_make_property_enquiry_params.recaptcha_site_key, { action: 'submit' }).then(function(token)
                {
                    form_obj.find('[name="g-recaptcha-response"]').val(token);
                    ph_submit_property_enquiry(form_obj);
                }).catch(submission_failed);
            }
            else
            {
                ph_submit_property_enquiry(form_obj); // If reCAPTCHA is undefined, still submit
            }
        }
        catch (error)
        {
            submission_failed();
        }

        return false;
    });

});

function ph_finish_property_enquiry(form_obj)
{
    form_obj.removeData('ph-enquiry-submitting');
    form_obj.removeClass('is-submitting').attr('aria-busy', 'false');
    var submit_controls = form_obj.data('ph-enquiry-submit-controls');
    if ( submit_controls )
    {
        submit_controls.prop('disabled', false);
        form_obj.removeData('ph-enquiry-submit-controls');
    }
}

function ph_submit_property_enquiry(form_obj)
{
    var data = form_obj.serialize() + '&' + jQuery.param({ 'action': 'propertyhive_make_property_enquiry' });

    jQuery.post( propertyhive_make_property_enquiry_params.ajax_url, data, function(response) {

        if (response.success == true)
        {
            if ( propertyhive_make_property_enquiry_params.redirect_url && propertyhive_make_property_enquiry_params.redirect_url != '' )
            {
                window.location.href = propertyhive_make_property_enquiry_params.redirect_url;
            }
            else
            {
                form_obj.addClass('is-success');
                form_obj.find('#enquirySuccess').fadeIn();
                form_obj.trigger('ph:success');

                form_obj.trigger("reset");
            }
        }
        else
        {
            console.log(response);
            if (response.reason == 'validation')
            {
                if ( response.errors && response.errors.length > 0 )
                {
                    let error_html = '';
                    for ( var i in response.errors )
                    {
                        if ( error_html != '' ) { error_html += ', '; }
                        error_html += response.errors[i]; 
                    }
                    form_obj.find('#enquiryValidation').text(error_html);
                }
                form_obj.find('#enquiryValidation').fadeIn();
                form_obj.trigger('ph:validation');
            }
            else if (response.reason == 'nosend')
            {
                form_obj.find('#enquiryError').fadeIn();
                form_obj.trigger('ph:nosend');
            }
        }

    }).fail(function() {
        form_obj.find('#enquiryError').fadeIn();
    }).always(function() {
        ph_finish_property_enquiry(form_obj);

        if ( propertyhive_make_property_enquiry_params.captcha_service == 'recaptcha' )
        {
            ph_reset_property_enquiry_recaptcha(form_obj);
        }
    });
}
// Reset only v2 widgets rendered inside the submitted form, including widget ID 0.
function ph_reset_property_enquiry_recaptcha(form_obj)
{
    if ( typeof grecaptcha === 'undefined' || typeof grecaptcha.reset !== 'function' )
    {
        return;
    }

    form_obj.find('[data-ph-recaptcha-widget-id]').each(function()
    {
        var widget_id = jQuery(this).attr('data-ph-recaptcha-widget-id');
        if ( /^\d+$/.test(widget_id) )
        {
            grecaptcha.reset(parseInt(widget_id, 10));
        }
    });
}
