plugins {
    id("com.android.application")
    id("org.jetbrains.kotlin.android")
    // Applied WITHOUT a version: the version (4.5.0) is declared ONCE in the
    // root build.gradle.kts. Do not add a version here.
    id("com.google.gms.google-services")
}

android {
    namespace = "com.example.remoteliveaudio"
    compileSdk = 34

    defaultConfig {
        applicationId = "com.example.remoteliveaudio"
        minSdk = 26
        targetSdk = 34
        versionCode = 2
        versionName = "2.0"

        testInstrumentationRunner = "androidx.test.runner.AndroidJUnitRunner"
    }

    buildTypes {
        release {
            isMinifyEnabled = false
            proguardFiles(
                getDefaultProguardFile("proguard-android-optimize.txt"),
                "proguard-rules.pro"
            )
        }
    }
    compileOptions {
        sourceCompatibility = JavaVersion.VERSION_17
        targetCompatibility = JavaVersion.VERSION_17
    }
    kotlinOptions {
        jvmTarget = "17"
    }
    buildFeatures {
        compose = true
    }
    composeOptions {
        // Compose Compiler 1.7.2 pairs with Kotlin 2.0.21 (root build).
        // 1.7.1 pairs with Kotlin 2.0.20 and FAILS the CI build with a
        // version-mismatch error when Kotlin is 2.0.21 (run #2, 2026-12-04).
        kotlinCompilerExtensionVersion = "1.7.2"
    }
    packaging {
        resources {
            excludes += "/META-INF/{AL2.0,LGPL2.1}"
        }
    }
}

dependencies {
    // Firebase BoM 33.7.0 (SPEC section 1: auth 23.1.0, firestore 25.1.0 in the book's screenshots)
    implementation(platform("com.google.firebase:firebase-bom:33.7.0"))
    implementation("com.google.firebase:firebase-auth")
    implementation("com.google.firebase:firebase-firestore")

    // WebRTC audio streaming (SPEC section 4, ch. 13)
    implementation("org.webrtc:google-webrtc:1.0.32006")

    implementation("androidx.core:core-ktx:1.13.1")
    implementation("androidx.lifecycle:lifecycle-runtime-ktx:2.8.5")
    implementation("androidx.lifecycle:lifecycle-runtime-compose:2.8.5")
    implementation("androidx.activity:activity-compose:1.9.2")
    implementation(platform("androidx.compose:compose-bom:2024.09.00"))
    implementation("androidx.compose.ui:ui")
    implementation("androidx.compose.ui:ui-graphics")
    implementation("androidx.compose.ui:ui-tooling-preview")
    implementation("androidx.compose.material3:material3")
    implementation("org.jetbrains.kotlinx:kotlinx-coroutines-android:1.8.1")

    debugImplementation("androidx.compose.ui:ui-tooling")
    debugImplementation("androidx.compose.ui:ui-test-manifest")

    testImplementation("junit:junit:4.13.2")
    androidTestImplementation("androidx.test.ext:junit:1.2.1")
    androidTestImplementation("androidx.test.espresso:espresso-core:3.6.1")
    androidTestImplementation(platform("androidx.compose:compose-bom:2024.09.00"))
    androidTestImplementation("androidx.compose.ui:ui-test-junit4")
}
