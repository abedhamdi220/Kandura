# EthioDeploy queue worker setup

Kandura uses Laravel's **database queue**. The migration
0001_01_01_000002_create_jobs_table.php creates the jobs, job_batches and
failed_jobs tables. Production deployment must run migrations before the web
app starts.

## Runtime settings

Set these project environment variables:

~~~dotenv
QUEUE_CONNECTION=database
DB_QUEUE=default
DB_QUEUE_AFTER_COMMIT=true
DB_QUEUE_RETRY_AFTER=90
QUEUE_FAILED_DRIVER=database-uuids
~~~

The worker timeout must remain lower than DB_QUEUE_RETRY_AFTER. The recommended
command below uses a 60-second timeout and a 90-second retry window, leaving
time for a timed-out job reservation to expire before another worker can pick
it up.

## Pro and Business plans

Keep the existing **web service** start command unchanged:

~~~bash
php artisan migrate --force && ethiodeploy-start
~~~

In the project's **Services** tab, add one service:

- Type: **Background worker**
- Name: queue
- Start command:

~~~bash
php artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=60 --backoff=5
~~~

The worker service uses the same repository, branch, project environment
variables and database addon as the web service. Do not add migrations to the
worker command: the web service owns schema migrations.

Start with one worker service. Increase the worker count only after observing
queue depth, job duration, memory usage and external provider rate limits.

## Free plan

EthioDeploy Free does not provide separate Background worker services. To
keep the web app and a best-effort worker in the same container, set the web
service Start command to:

~~~bash
php artisan migrate --force && (php artisan queue:work database --queue=default --sleep=3 --tries=3 --timeout=60 --backoff=5 &) && ethiodeploy-start
~~~

This worker runs only while the web container is awake. The Free web service
can sleep after inactivity, so queued notifications may wait until a request
wakes the app. This is not an always-on background worker. If asynchronous
notifications must be processed independently of web traffic, use a plan
with Background worker services.

Setting QUEUE_CONNECTION=sync is an alternative for a low-volume Free
deployment, but it runs queued listeners and notifications during the HTTP
request and removes asynchronous processing; it is not equivalent to a
background worker.

## Scheduler

Kandura currently has no application-specific scheduled jobs. routes/console.php
contains only Laravel's sample inspire command scheduled hourly. Do not add a
scheduler service or schedule:work process until the application introduces
real scheduled work (for example, reminders, expiry checks or cleanup tasks).

## What the worker processes

Laravel event discovery finds listeners in app/Listeners. The current code
contains 12 listeners implementing ShouldQueue:

- Admin: coupon-use, new-design, new-order, new-customer and new-review notices.
- Customer: invoice delivery, new-coupon, completed-order invoice, new-design,
  new-review, order-status and wallet notices.

Nine notification classes also implement ShouldQueue; they are queued from
the listeners. CreateInvoice is intentionally synchronous and runs after
OrderCreated is dispatched after commit.

## Monitoring

Check the EthioDeploy worker's **Logs** after deployment. A verbose worker
includes job IDs and queue names. Pending work remains in jobs; failed work is
recorded in failed_jobs.

Useful inspection commands:

~~~bash
php artisan queue:failed
php artisan queue:monitor database:default --max=100
~~~

After fixing the cause of a failed job, retry selected failures with
php artisan queue:retry <uuid>. Use php artisan queue:retry all only after
reviewing the failed queue: retrying can repeat external notifications if a
provider accepted a message but the worker did not receive its acknowledgement.

EthioDeploy restarts Background worker services when deploying new code.
For a self-managed worker, restart it after each deployment because Laravel
workers are long-lived and do not automatically load changed code.
