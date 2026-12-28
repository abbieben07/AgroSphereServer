@echo off
setlocal enabledelayedexpansion

REM Specify the path to your .env file
set "env_file=.env"

REM Loop through each line in the .env file
for /f "usebackq delims=" %%a in ("%env_file%") do (
    REM Split the line into variable name and value
    for /f "tokens=1,* delims==" %%b in ("%%a") do (
        REM Set the environment variable
        set "%%b=%%c"
    )
)

if /i "%~1" == "decrypt" (
    php artisan env:decrypt --force --key=!ENV_KEY_DEVE! --env=development
    php artisan env:decrypt --force --key=!ENV_KEY_PROD! --env=production
    php artisan env:decrypt --force --key=!ENV_KEY_TEST! --env=testing
) else if /i "%~1" == "encrypt" (
    php artisan env:encrypt --force --key=!ENV_KEY_DEVE! --env=development
    php artisan env:encrypt --force --key=!ENV_KEY_PROD! --env=production
    php artisan env:encrypt --force --key=!ENV_KEY_TEST! --env=testing
) else (
    echo Invalid argument. Please specify 'decrypt' or 'encrypt'.
)

endlocal
