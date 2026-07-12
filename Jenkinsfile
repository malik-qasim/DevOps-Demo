pipeline {
    agent any

    environment {
        DOCKERHUB_IMAGE = credentials('dockerhub-image-name')
        DOCKERHUB_CREDS = credentials('dockerhub-creds')
        BUILD_TAG = "${env.BUILD_NUMBER}"
        APP_PORT = '8081'
        APP_URL = 'http://devops-helpdesk-app/health.php'
        FALLBACK_EMAIL = 'collaborator@example.com'
        DB_NAME = 'helpdesk'
        DB_USER = 'helpdesk'
        DB_PASSWORD = 'helpdesk'
        DB_ROOT_PASSWORD = 'rootpassword'
        DEMO_DELAY_SECONDS = '6'
    }

    stages {
        stage('Checkout From GitHub') {
            steps {
                checkout scm
                script {
                    env.COMMIT_AUTHOR_EMAIL = sh(script: 'git log -1 --pretty=format:%ae', returnStdout: true).trim()
                    env.COMMIT_AUTHOR_NAME = sh(script: 'git log -1 --pretty=format:%an', returnStdout: true).trim()
                    env.EMAIL_RECIPIENTS = env.COMMIT_AUTHOR_EMAIL ?: env.DEFAULT_RECIPIENTS ?: env.FALLBACK_EMAIL
                    echo "Notification recipient: ${env.EMAIL_RECIPIENTS}"
                }
            }
        }

        stage('Prepare Environment File') {
            steps {
                sh 'test -f .env || cp .env.example .env'
            }
        }

        stage('Build And Start App Environment') {
            steps {
                sh 'docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml up -d --build'
            }
        }

        stage('Run Tests In Test Compose') {
            steps {
                sh '''bash -o pipefail -c "docker compose -f docker-compose.test.yml up --abort-on-container-exit --exit-code-from php-tests 2>&1 | tee test-results.txt"'''
            }
            post {
                always {
                    archiveArtifacts artifacts: 'test-results.txt', allowEmptyArchive: true
                    sh 'docker compose -f docker-compose.test.yml down --remove-orphans || true'
                }
            }
        }

        stage('Down Temporary Environment') {
            steps {
                sh 'docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml down --remove-orphans -v'
            }
        }

        stage('Build App Image') {
            steps {
                sh 'docker build -t $DOCKERHUB_IMAGE:$BUILD_TAG -t $DOCKERHUB_IMAGE:latest .'
            }
        }

        stage('Push App Image To Docker Hub') {
            steps {
                sh 'echo $DOCKERHUB_CREDS_PSW | docker login -u $DOCKERHUB_CREDS_USR --password-stdin'
                sh 'docker push $DOCKERHUB_IMAGE:$BUILD_TAG'
                sh 'docker push $DOCKERHUB_IMAGE:latest'
            }
        }

        stage('Deploy With Docker Run') {
            steps {
                sh 'chmod +x scripts/deploy-docker-run.sh && bash -n scripts/deploy-docker-run.sh && bash scripts/deploy-docker-run.sh'
            }
        }


        stage('Start Monitoring Stack') {
            steps {
                sh 'docker network inspect devops-helpdesk-net >/dev/null 2>&1 || docker network create devops-helpdesk-net; docker compose -p devops-helpdesk-monitoring -f docker-compose.monitoring.yml up -d'
            }
        }
        stage('Smoke Test Live Deployment') {
            steps {
                sh 'for i in $(seq 1 30); do docker run --rm --network devops-helpdesk-net curlimages/curl:8.10.1 -fsS $APP_URL && exit 0; sleep 4; done; docker ps -a --filter name=devops-helpdesk; docker logs devops-helpdesk-app || true; exit 1'
            }
        }
    }

    post {
        success {
            emailext(
                subject: "SUCCESS: ${env.JOB_NAME} #${env.BUILD_NUMBER}",
                to: "${env.EMAIL_RECIPIENTS}",
                body: "Build succeeded. Compose environment worked, tests passed, image was pushed, and docker run deployment completed.\nCommit author: ${env.COMMIT_AUTHOR_NAME} <${env.COMMIT_AUTHOR_EMAIL}>\n\nJob: ${env.BUILD_URL}"
            )
        }
        failure {
            sh 'test -f test-results.txt || echo NO_TEST_RESULTS_PRODUCED_PIPELINE_FAILED_BEFORE_OR_OUTSIDE_TEST_STAGE > test-results.txt'
            archiveArtifacts artifacts: 'test-results.txt', allowEmptyArchive: true
            emailext(
                subject: "FAILED: ${env.JOB_NAME} #${env.BUILD_NUMBER}",
                to: "${env.EMAIL_RECIPIENTS}",
                body: "Build failed. test-results.txt is attached when available, and is also archived in Jenkins artifacts.\nCommit author: ${env.COMMIT_AUTHOR_NAME} <${env.COMMIT_AUTHOR_EMAIL}>\n\nJob: ${env.BUILD_URL}",
                attachLog: true,
                attachmentsPattern: 'test-results.txt'
            )
        }
        always {
            sh 'docker network inspect devops-helpdesk-net >/dev/null 2>&1 || docker network create devops-helpdesk-net; docker compose -p devops-helpdesk-monitoring -f docker-compose.monitoring.yml up -d || true'
            sh 'docker compose -f docker-compose.test.yml down --remove-orphans || true'
            sh 'docker compose -p devops-helpdesk-ci -f docker-compose.ci.yml down --remove-orphans -v || true'
            sh 'docker logout || true'
        }
    }
}



