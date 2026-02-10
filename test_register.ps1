$body = @{
    name = "Test User Script 2"
    email = "testscript2@example.com"
    password = "password"
} | ConvertTo-Json

try {
    $response = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/register" -Method Post -Body $body -ContentType "application/json"
    $response | ConvertTo-Json
    $response.access_token | Out-File -Encoding ascii token.txt
} catch {
    $_.Exception.Response.StatusCode.value__
    $reader = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())
    $reader.ReadToEnd()
}
