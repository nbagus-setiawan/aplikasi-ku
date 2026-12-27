const {
  withAppBuildGradle,
  withGradleProperties,
} = require("@expo/config-plugins");

const compilePoolArguments = [
  "-DCMAKE_JOB_POOLS=compile_pool=1",
  "-DCMAKE_JOB_POOL_COMPILE=compile_pool",
];

const gradleOptimizationProperties = [
  ["reactNativeArchitectures", "arm64-v8a,armeabi-v7a"],
  ["android.enableMinifyInReleaseBuilds", "true"],
  ["android.enableShrinkResourcesInReleaseBuilds", "true"],
];

function upsertGradleProperty(props, key, value) {
  const existingProperty = props.find(
    (item) => item.type === "property" && item.key === key,
  );

  if (existingProperty) {
    existingProperty.value = value;
  } else {
    props.push({ type: "property", key, value });
  }
}

function withCmakeJobPool(config) {
  config = withAppBuildGradle(config, (config) => {
    const gradle = config.modResults.contents;
    const presentPoolArguments = compilePoolArguments.filter((argument) =>
      gradle.includes(argument),
    );

    if (
      presentPoolArguments.length > 0 &&
      presentPoolArguments.length !== compilePoolArguments.length
    ) {
      throw new Error("Partial CMake job-pool configuration already exists.");
    }

    if (presentPoolArguments.length === 0) {
      const defaultConfigStart = /(\n\s*defaultConfig\s*\{\s*\n)/;
      if (!defaultConfigStart.test(gradle)) {
        throw new Error(
          "Could not find defaultConfig in android/app/build.gradle.",
        );
      }

      config.modResults.contents = gradle.replace(
        defaultConfigStart,
        `$1        externalNativeBuild {
            cmake {
                arguments "${compilePoolArguments[0]}", "${compilePoolArguments[1]}"
            }
        }
`,
      );
    }

    return config;
  });

  config = withGradleProperties(config, (config) => {
    for (const [key, value] of gradleOptimizationProperties) {
      upsertGradleProperty(config.modResults, key, value);
    }
    return config;
  });

  return config;
}

module.exports = withCmakeJobPool;
