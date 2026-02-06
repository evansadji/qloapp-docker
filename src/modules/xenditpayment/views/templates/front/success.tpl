{*
* Xendit Success Page Template
*}

{extends file='page.tpl'}

{block name='page_content'}
<div class="card">
    <div class="card-block" style="text-align: center; padding: 40px;">
        <i class="material-icons" style="font-size: 64px; color: #4CAF50;">check_circle</i>
        <h1>{l s='Payment Received!' mod='xenditpayment'}</h1>
        <p>{l s='We are processing your order. Please wait...' mod='xenditpayment'}</p>
        <div class="spinner-border" role="status" style="margin: 20px 0;">
            <span class="sr-only">Loading...</span>
        </div>
        <p id="redirect-message" style="color: #666;"></p>
    </div>
</div>

<script>
var checkCount = 0;
var maxChecks = 30;

function checkOrderStatus() {
    checkCount++;
    document.getElementById('redirect-message').innerText = 'Checking order status... (' + checkCount + ')';
    
    fetch('{$check_url|escape:'javascript':'UTF-8'}')
        .then(response => response.json())
        .then(data => {
            if (data.order_id) {
                window.location.href = data.redirect_url;
            } else if (checkCount < maxChecks) {
                setTimeout(checkOrderStatus, 2000);
            } else {
                document.getElementById('redirect-message').innerHTML = 
                    'Order is being processed. <a href="{$link->getPageLink('my-account')|escape:'javascript':'UTF-8'}">Check My Account</a>';
            }
        })
        .catch(err => {
            if (checkCount < maxChecks) {
                setTimeout(checkOrderStatus, 2000);
            }
        });
}

setTimeout(checkOrderStatus, 2000);
</script>
{/block}
