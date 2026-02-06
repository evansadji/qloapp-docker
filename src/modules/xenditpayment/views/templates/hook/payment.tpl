{*
* Xendit Payment Hook Template
*}

<div class="row">
    <div class="col-xs-12">
        <p class="payment_module">
            <a href="{$link->getModuleLink('xenditpayment', 'payment', [], true)|escape:'html':'UTF-8'}" 
               class="xendit-payment" 
               title="{l s='Pay with Xendit' mod='xenditpayment'}">
                <img src="{$this_path_ssl|escape:'htmlall':'UTF-8'}views/img/xendit-logo.png" 
                     alt="{l s='Xendit' mod='xenditpayment'}" 
                     width="120" height="40" 
                     style="max-height: 40px; margin-right: 10px;" />
                {l s='Pay with Xendit' mod='xenditpayment'}
                <span style="font-size: 11px; color: #555; display: block; margin-top: 5px;">
                    {if $va_enabled}
                        <span class="badge">Virtual Account</span>
                    {/if}
                    {if $ewallet_enabled}
                        <span class="badge">E-Wallet</span>
                    {/if}
                    {if $qris_enabled}
                        <span class="badge">QRIS</span>
                    {/if}
                    {if $cc_enabled}
                        <span class="badge">Credit Card</span>
                    {/if}
                </span>
            </a>
        </p>
    </div>
</div>

<style>
.xendit-payment {
    display: flex !important;
    align-items: center;
    flex-wrap: wrap;
}
.xendit-payment .badge {
    background: #0d6efd;
    color: white;
    padding: 2px 8px;
    border-radius: 10px;
    margin-right: 5px;
    font-size: 10px;
}
</style>
