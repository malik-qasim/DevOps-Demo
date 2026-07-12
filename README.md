# DevOps Helpdesk Demo

A small LAMP-style helpdesk app for demonstrating a complete DevOps pipeline:

- Signup and login
- Ticket creation
- Ticket status updates
- Dashboard metrics
- Health endpoint
- Dockerized PHP/Apache and MySQL deployment
- Jenkins CI/CD pipeline
- Docker Hub image push
- Prometheus, Blackbox Exporter, and Alertmanager email alerts

## Recommended Pipeline Flow

Your idea is good, with one important correction: push only the custom application image to Docker Hub. Do not build and push a MySQL image unless you have customized MySQL itself. In this demo:

- Custom image: `yourname/devops-helpdesk` is built from this repository and pushed to Docker Hub.
- Database image: `mysql:8.0` is pulled from Docker Hub as an official base image.
- Database data: stored in a persistent named Docker volume called `devops-helpdesk-db-data`.

The Jenkins pipeline now demonstrates this flow:

1. Fetch latest code from GitHub.
2. Run `docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml up -d --build` to start an isolated temporary app environment from the freshly fetched code.
3. Run `docker compose -f docker-compose.test.yml up --abort-on-container-exit --exit-code-from php-tests` to test the code in a separate test container.
4. Run `docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml down --remove-orphans -v` to remove the temporary CI environment.
5. Build the app image with `docker build`.
6. Push the app image with `docker push`.
7. Deploy using `docker run` for MySQL and the app.
8. Keep MySQL data in a persistent Docker volume.

## Quick Start On EC2

Jenkins can use port `8080`. The app uses port `8081`.

1. Install Docker and Docker Compose v2.
2. Clone this repository on the EC2 instance.
3. Run:

```bash
chmod +x setup.sh
./setup.sh
```

4. Open:

- Jenkins: `http://YOUR_EC2_PUBLIC_IP:8080`
- App: `http://YOUR_EC2_PUBLIC_IP:8081`
- Prometheus: `http://YOUR_EC2_PUBLIC_IP:9090`
- Alertmanager: `http://YOUR_EC2_PUBLIC_IP:9093`

Demo login:

- Email: `demo@example.com`
- Password: `password`

## Manual Commands For Classroom Explanation

These are the core commands your learners can see in Jenkins stages.

Start the temporary app environment from the code Jenkins just fetched:

```bash
docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml up -d --build
```

Run tests in a separate Compose file:

```bash
docker compose -f docker-compose.test.yml up --abort-on-container-exit --exit-code-from php-tests
```

Stop temporary environments:

```bash
docker compose -f docker-compose.test.yml down --remove-orphans
docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml down --remove-orphans -v
```

Build and push the custom app image:

```bash
docker build -t yourname/devops-helpdesk:BUILD_NUMBER -t yourname/devops-helpdesk:latest .
docker push yourname/devops-helpdesk:BUILD_NUMBER
docker push yourname/devops-helpdesk:latest
```

Deploy with `docker run` and persistent MySQL storage:

```bash
export DOCKERHUB_IMAGE=yourname/devops-helpdesk
export BUILD_TAG=latest
chmod +x scripts/deploy-docker-run.sh
scripts/deploy-docker-run.sh
```

Stop the `docker run` deployment but keep database data:

```bash
scripts/stop-docker-run.sh
```

Delete the persistent database volume only when you want a clean database:

```bash
docker volume rm devops-helpdesk-db-data
```

## Jenkins Setup

Required Jenkins plugins:

- Git
- Pipeline
- Email Extension Plugin
- GitHub Integration or Generic Webhook Trigger

Required Jenkins credentials:

- `dockerhub-creds`: Username/password credential for Docker Hub.
- `dockerhub-image-name`: Secret text containing your image name, for example `yourname/devops-helpdesk`.

Jenkins must be allowed to run Docker commands. On Ubuntu this usually means adding the Jenkins user to the Docker group and restarting Jenkins:

```bash
sudo usermod -aG docker jenkins
sudo systemctl restart jenkins
```

For email notifications, configure Jenkins global SMTP settings and set `DEFAULT_RECIPIENTS` in the job or Jenkins environment.


## Final EC2/Jenkins Configuration Checklist

Before the live demo, confirm these items:

- GitHub webhook points to `http://YOUR_EC2_PUBLIC_IP:8080/github-webhook/` or the webhook URL required by your Jenkins trigger plugin.
- Jenkins job uses `Pipeline script from SCM`, repository URL, correct branch, and script path `Jenkinsfile`.
- Jenkins credentials IDs match the Jenkinsfile exactly: `dockerhub-creds` and `dockerhub-image-name`.
- Jenkins user can run Docker commands.
- EC2 security group allows inbound ports `8080` for Jenkins, `8081` for the app, `9090` for Prometheus, and optionally `9093` for Alertmanager during the demo.
- Docker Hub repository exists and the Jenkins Docker Hub credential has permission to push to it.
- Jenkins Email Extension SMTP is configured for build success/failure emails.
- Alertmanager SMTP is configured separately if you want Prometheus alert emails. Jenkins email settings do not automatically configure Alertmanager.
- Do not commit real SMTP passwords to public GitHub. Keep real Alertmanager email settings only on EC2, or use a private secret-management approach.

After a successful deployment, Jenkins starts monitoring with:

```bash
docker compose -f docker-compose.monitoring.yml up -d
```

That monitoring stack joins the `devops-helpdesk-net` Docker network created by the deployment script and probes:

```text
http://devops-helpdesk-app/health.php
http://devops-helpdesk-app/dashboard.php?slow=1
```


## Private Alertmanager Gmail File On EC2

Do not commit real Gmail credentials to GitHub. Keep the real Alertmanager config outside the Jenkins workspace so Git checkout or workspace cleanup cannot remove it.

Create this private file on EC2:

```text
/opt/devops-helpdesk-secrets/alertmanager.yml
```

Use these commands:

```bash
sudo mkdir -p /opt/devops-helpdesk-secrets
sudo nano /opt/devops-helpdesk-secrets/alertmanager.yml
```

Put real values only in that EC2 file:

```yaml
global:
  smtp_smarthost: 'smtp.gmail.com:587'
  smtp_from: 'your-email@gmail.com'
  smtp_auth_username: 'your-email@gmail.com'
  smtp_auth_password: 'your-gmail-app-password'
  smtp_require_tls: true

route:
  receiver: training-email
  group_wait: 10s
  group_interval: 30s
  repeat_interval: 30m

receivers:
  - name: training-email
    email_configs:
      - to: 'recipient@example.com'
        send_resolved: true
```

If the old workspace path was accidentally created as a directory, remove it from the Jenkins workspace:

```bash
sudo rm -rf /var/lib/jenkins/workspace/YOUR_JOB_NAME/monitoring/alertmanager/alertmanager.local.yml
```
## Prometheus And Alert Email Setup

Edit `monitoring/alertmanager/alertmanager.yml`:

```yaml
smtp_from: 'your-email@gmail.com'
smtp_auth_username: 'your-email@gmail.com'
smtp_auth_password: 'your-app-password'
to: 'collaborator@example.com'
```

For Gmail, use an app password, not your normal Gmail password.

## Demo Flow

### 1. Show The Live Website

Open the app, sign up or use the seeded account, create a ticket, and move it from Open to In Progress or Resolved.

### 2. Successful Commit Demo

Change the title in:

```text
app/public/index.php
app/src/views/header.php
```

Example change:

```text
DevOps Helpdesk
```

to:

```text
Campus DevOps Helpdesk
```

Commit and push. Jenkins should receive the webhook, build, test, push, deploy, smoke test, and email success.

### 3. Failed Test Demo

Break ticket validation in:

```text
app/src/validation.php
```

Comment out or remove this block:

```php
if (trim($title) === '') {
    $errors[] = 'Ticket title is required.';
}
```

Commit and push. Jenkins should fail during the test stage and send a failure email. Then revert the change and push again to recover.


### Response-Time Alert Commit Demo

Prometheus monitors the normal dashboard URL:

```text
http://34.229.183.104:8081/dashboard.php
```

For the alert demo, make a commit that adds this line near the top of `app/public/dashboard.php`, immediately after the `require_once` line and before `require_login();`:

```php
sleep(6);
```

Commit and push. Jenkins will deploy the slower page. Prometheus should move `HelpdeskPageSlow` from Pending to Firing within roughly 15-25 seconds.

After the demo, remove `sleep(6);`, commit, and push again to recover.

### 4. Slow Page Alert Demo

The app includes a slow demo page:

```text
http://YOUR_EC2_PUBLIC_IP:8081/dashboard.php?slow=1
```

Prometheus probes this URL through Blackbox Exporter. The alert in `monitoring/prometheus/alerts.yml` fires when response time is above 3 seconds for 30 seconds.

To make the delay more obvious, increase this in `.env`:

```text
DEMO_DELAY_SECONDS=6
```

Expected alert:

```text
HelpdeskPageSlow
```

## Ports

- `8080`: Jenkins
- `8081`: App
- `9090`: Prometheus
- `9093`: Alertmanager
- `9115`: Blackbox exporter



