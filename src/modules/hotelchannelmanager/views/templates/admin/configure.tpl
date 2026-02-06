{*
* Channel Manager Configuration Template
*}

<div class="panel">
    <div class="panel-heading">
        <i class="icon-cogs"></i> {l s='Channel Manager Configuration' mod='hotelchannelmanager'}
    </div>
    
    <div class="panel-body">
        <div class="row">
            <div class="col-md-12">
                <h4>{l s='Quick Start Guide' mod='hotelchannelmanager'}</h4>
                <ol>
                    <li>{l s='Add your channels (Traveloka, Tiket.com) with API credentials' mod='hotelchannelmanager'}</li>
                    <li>{l s='Map your room types to channel room types' mod='hotelchannelmanager'}</li>
                    <li>{l s='Configure webhook URLs in channel dashboards' mod='hotelchannelmanager'}</li>
                    <li>{l s='Setup cron job for automatic synchronization' mod='hotelchannelmanager'}</li>
                </ol>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="alert alert-info">
                    <h4><i class="icon-info-circle"></i> {l s='Webhook URLs' mod='hotelchannelmanager'}</h4>
                    <p><strong>Traveloka:</strong></p>
                    <code>{$webhook_url_traveloka}</code>
                    <br><br>
                    <p><strong>Tiket.com:</strong></p>
                    <code>{$webhook_url_tiketcom}</code>
                </div>
            </div>

            <div class="col-md-6">
                <div class="alert alert-warning">
                    <h4><i class="icon-warning"></i> {l s='Cron Job Setup' mod='hotelchannelmanager'}</h4>
                    <p>{l s='Add this to your crontab:' mod='hotelchannelmanager'}</p>
                    <code>*/15 * * * * php {$cron_path}</code>
                    <br><br>
                    <p>{l s='Or via URL:' mod='hotelchannelmanager'}</p>
                    <code>*/15 * * * * curl "{$cron_url}"</code>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-12">
                <h4>{l s='Statistics' mod='hotelchannelmanager'}</h4>
                <div class="row">
                    <div class="col-md-3">
                        <div class="panel">
                            <div class="panel-body text-center">
                                <h3>{$stats.total_channels}</h3>
                                <p>{l s='Active Channels' mod='hotelchannelmanager'}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="panel">
                            <div class="panel-body text-center">
                                <h3>{$stats.total_mappings}</h3>
                                <p>{l s='Room Mappings' mod='hotelchannelmanager'}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="panel">
                            <div class="panel-body text-center">
                                <h3>{$stats.pending_sync}</h3>
                                <p>{l s='Pending Sync' mod='hotelchannelmanager'}</p>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="panel">
                            <div class="panel-body text-center">
                                <h3>{$stats.total_bookings}</h3>
                                <p>{l s='Total Bookings' mod='hotelchannelmanager'}</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
