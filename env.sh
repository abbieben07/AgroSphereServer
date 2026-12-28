#!/bin/zsh

# Specify the path to your .env file
env_file=".env"

# Read the .env file line by line and set environment variables
while IFS= read -r line; do
    # Check if line is empty or starts with # (comment)
    if [[ -n "$line" && "$line" != \#* ]]; then
        # Split the line into variable name and value
        var_name="${line%%=*}"
        var_value="${line#*=}"
        # Set the environment variable
        export "$var_name"="$var_value"
    fi
done <"$env_file"

if [[ "$1" == "decrypt" ]]; then
    php artisan env:decrypt --force --key="$ENV_KEY_DEV" --env=development
    # php artisan env:decrypt --force --key="$ENV_KEY_STAG" --env=staging
     php artisan env:decrypt --force --key="$ENV_KEY_PROD" --env=production
     php artisan env:decrypt --force --key="$ENV_KEY_TEST" --env=testing
    #php artisan env:decrypt --force --key="$ENV_KEY_DUSK" --env=dusk
    # php artisan env:decrypt --force --key="$ENV_KEY_DOCS" --env=docs
    elif [[ "$1" == "encrypt" ]]; then
    php artisan env:encrypt --force --key="$ENV_KEY_DEV" --env=development
    # php artisan env:encrypt --force --key="$ENV_KEY_STAG" --env=staging
     php artisan env:encrypt --force --key="$ENV_KEY_PROD" --env=production
     php artisan env:encrypt --force --key="$ENV_KEY_TEST" --env=testing
    #php artisan env:encrypt --force --key="$ENV_KEY_DUSK" --env=dusk
    # php artisan env:encrypt --force --key="$ENV_KEY_DOCS" --env=docs
else
    echo "Invalid argument. Please specify 'decrypt' or 'encrypt'."
fi
