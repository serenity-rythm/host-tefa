# Midtrans Snap Sandbox

## Configuration

Add the Sandbox credentials from Midtrans to the application root `.env`:

```env
MIDTRANS_SERVER_KEY=SB-Mid-server-...
MIDTRANS_CLIENT_KEY=SB-Mid-client-...
MIDTRANS_IS_PRODUCTION=false
PAYMENT_ENABLED_METHODS=qris,bca_va,bni_va,gopay
PAYMENT_EXPIRY_HOURS=24
```

`MIDTRANS_SERVER_KEY` is only used by Laravel and is never sent to the browser. The client key is used by Snap.js. Remove or leave `PAYMENT_ENABLED_METHODS` empty to allow every method enabled for the Midtrans account. Then run:

```sh
php artisan config:clear
php artisan migrate
```

Configure the same notification URL in Midtrans Sandbox:

```text
https://<public-tunnel-host>/payments/midtrans/notification
```

## Test locally

Start the app and expose its port with a tunnel such as ngrok:

```sh
php artisan serve --host 0.0.0.0 --port 8000
ngrok http 8000
```

Set the ngrok HTTPS address as the Midtrans notification URL above. Keep the tunnel running; its hostname must match the configured notification URL. For an automated expiry sweep during local testing, run the Laravel scheduler in another terminal:

```sh
php artisan schedule:work
```

On the server, configure the usual Laravel scheduler cron once per minute:

```cron
* * * * * cd /path/to/host-tefa && php artisan schedule:run >> /dev/null 2>&1
```

Sign in as a general user, submit a project using an active paid plan, and complete a Sandbox transaction in the Snap popup. Midtrans posts the result to the tunneled webhook. The project remains pending payment until the signed notification reports `settlement` (or an accepted `capture`); only then is it sent to admin approval. A student submission remains free and does not create an order or payment.

The webhook validates Midtrans' `signature_key`, checks the amount against the stored order, and safely accepts repeated notifications. You can confirm delivery in the Midtrans Sandbox dashboard and inspect the associated order/payment rows in the application's database. Pending orders expire after the configured number of hours; the scheduler marks them `expired`.
