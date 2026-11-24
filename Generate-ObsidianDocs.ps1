$ErrorActionPreference = "Stop"
$project = $PSScriptRoot
$docs = Join-Path $project "docs\Generated"
$folders = @("app\controllers", "app\models", "app\core")
New-Item -ItemType Directory -Path $docs -Force | Out-Null
$index = @("# ClassicModels Code Documentation", "", "Automatically generated from PHP source files.", "", "## Components", "")
foreach ($folder in $folders) {
    $source = Join-Path $project $folder
    if (!(Test-Path $source)) { continue }
    $files = Get-ChildItem -LiteralPath $source -Filter "*.php" -File -Recurse
    foreach ($file in $files) {
        $content = Get-Content -LiteralPath $file.FullName -Raw
        if ([string]::IsNullOrWhiteSpace($content)) {
            Write-Host "Skipping empty PHP file: $($file.Name)"
            continue
        }
        $classMatch = [regex]::Match($content, '(?m)\bclass\s+(\w+)')
        $className = if ($classMatch.Success) { $classMatch.Groups[1].Value } else { $file.BaseName }
        $methods = [regex]::Matches($content, '(?m)\bfunction\s+(\w+)\s*\(')
        $relativePath = $file.FullName.Substring($project.TrimEnd('\').Length + 1).Replace('\', '/')
        $noteName = $relativePath.Replace('/', '__') -replace '\.php$', ''
        $note = @("# $className", "", "**Source:** ``$relativePath``", "", "## Methods", "")
        foreach ($method in $methods) { $note += "- ``$($method.Groups[1].Value)()``" }
        if ($methods.Count -eq 0) { $note += "No named methods detected." }
        $note += ""
        $note += "## Navigation"
        $note += ""
        $note += "[[ClassicModels Code Documentation]]"
        $output = Join-Path $docs "$noteName.md"
        $note | Set-Content -LiteralPath $output -Encoding UTF8
        $index += "- [[$noteName|$className]]"
    }
}
$index | Set-Content -LiteralPath (Join-Path $docs "ClassicModels Code Documentation.md") -Encoding UTF8
Write-Host "Documentation generated successfully."
Write-Host "Location: $docs"
