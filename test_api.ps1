$baseUrl = "http://127.0.0.1:8000/api"
$email = "testuser" + (Get-Random) + "@example.com"
$password = "password123"

Write-Host "Registering user: $email"
try {
    $registerResponse = Invoke-RestMethod -Uri "$baseUrl/register" -Method Post -Body @{
        name = "Test User"
        email = $email
        password = $password
        password_confirmation = $password
    } -ErrorAction Stop
    Write-Host "Registration Successful: $($registerResponse | ConvertTo-Json -Depth 2)"
} catch {
    Write-Host "Registration Failed: $_"
    try { echo $_.Exception.Response.StatusCode.value__ } catch {}
}

Write-Host "`nLogging in..."
try {
    $loginResponse = Invoke-RestMethod -Uri "$baseUrl/login" -Method Post -Body @{
        email = $email
        password = $password
    } -ErrorAction Stop
    Write-Host "Login Successful. Token: $($loginResponse.token)"
} catch {
    Write-Host "Login Failed: $_"
}
