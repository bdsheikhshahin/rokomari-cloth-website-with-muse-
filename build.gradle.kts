// Top-level build file — Remote Live Audio v2.0
// The Google Services plugin version is declared HERE and ONLY here (4.5.0).
// Declaring it a second time (e.g. 4.4.2 in the app module) is the handbook's
// documented failure case (SPEC section 1, section 7) and must NOT recur.
plugins {
    id("com.android.application") version "8.7.3" apply false
    id("org.jetbrains.kotlin.android") version "2.0.21" apply false
    // Kotlin 2.0 REQUIRES the Compose Compiler Gradle plugin when compose is
    // enabled (AGP fails the build without it — run #4, 2026-12-04). The old
    // composeOptions kotlinCompilerExtensionVersion property is no longer
    // honoured in Kotlin 2.0, so do not go back to it.
    id("org.jetbrains.kotlin.plugin.compose") version "2.0.21" apply false
    id("com.google.gms.google-services") version "4.5.0" apply false
}
