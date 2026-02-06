{*
* Xendit Payment Return Template
*}

{if $status == 'ok'}
    <div class="alert alert-success">
        <h4>{l s='Your payment has been received!' mod='xenditpayment'}</h4>
        <p>{l s='Your order' mod='xenditpayment'} <strong>#{$id_order|escape:'htmlall':'UTF-8'}</strong> ({l s='Reference' mod='xenditpayment'}: <strong>{$reference|escape:'htmlall':'UTF-8'}</strong>) {l s='has been confirmed.' mod='xenditpayment'}</p>
        <p>{l s='You will receive an email confirmation shortly.' mod='xenditpayment'}</p>
    </div>
{else}
    <div class="alert alert-warning">
        <h4>{l s='Payment Status' mod='xenditpayment'}</h4>
        <p>{l s='Your payment is being processed. We will notify you once confirmed.' mod='xenditpayment'}</p>
    </div>
{/if}
