plugins {
  alias(libs.plugins.android.application)
  alias(libs.plugins.google.services)
}

android {
  namespace = "com.devicecare.app"
  compileSdk = 36
  defaultConfig {
    applicationId = "com.devicecare.app"
    minSdk = 26
    targetSdk = 36
    versionCode = 5
    versionName = "1.5.0"
  }

  buildTypes {
    release {
      isMinifyEnabled = false
      proguardFiles(getDefaultProguardFile("proguard-android-optimize.txt"), "proguard-rules.pro")
    }
  }
  compileOptions {
    sourceCompatibility = JavaVersion.VERSION_17
    targetCompatibility = JavaVersion.VERSION_17
  }
  buildFeatures {
    compose = false
    aidl = false
    buildConfig = false
    shaders = false
  }

  packaging {
    resources {
      excludes += "/META-INF/{AL2.0,LGPL2.1}"
    }
  }
}

dependencies {
  implementation("io.github.webrtc-sdk:android:125.6422.06")
  implementation(platform("com.google.firebase:firebase-bom:33.7.0"))
  implementation("com.google.firebase:firebase-messaging")
}
