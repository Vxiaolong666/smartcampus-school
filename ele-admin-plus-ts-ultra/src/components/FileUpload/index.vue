<!-- 附件上传 -->
<template>
  <CommonUpload
    v-bind="pick($props, commonUploadPropKeys)"
    :beforePreview="handleBeforePreview"
    v-model="files"
  />
</template>

<script lang="ts" setup>
  import type { PropType } from 'vue';
  import { ref, watch } from 'vue';
  import { pick } from 'lodash-es';
  import type {
    UploadItem,
    ListType
  } from 'ele-admin-plus/es/ele-upload-list/types';
  import { isImageUrl } from '@/utils/common';
  import CommonUpload from '@/components/CommonUpload/index.vue';
  import {
    commonUploadProps,
    commonUploadPropKeys
  } from '@/components/CommonUpload/props';

  defineOptions({ name: 'FileUpload' });

  const props = defineProps({
    ...commonUploadProps,
    listType: {
      type: String as PropType<ListType>,
      default: 'file'
    },
    /** 绑定值 */
    modelValue: String
  });

  const emit = defineEmits<{
    (e: 'update:modelValue', value?: string): void;
    (e: 'change', value?: string): void;
  }>();

  /** 绑定值数据类型 */
  interface DataValueItem {
    url: string;
    name?: string;
  }

  /** 上传组件数据 */
  const files = ref<UploadItem[]>([]);

  /** 判断是否是图片 */
  const isImage = (url?: string) => {
    return isImageUrl(url);
  };

  /** 图片预览钩子 */
  const handleBeforePreview = (item: UploadItem) => {
    if (!isImage(item.url)) {
      if (item.url) {
        window.open(item.url);
      } else if (item.file && !item.file.type.startsWith('image')) {
        window.open(URL.createObjectURL(item.file));
      }
      return false;
    }
  };

  /** 更新绑定值 */
  const updateModelValue = (value: string) => {
    const oldValue = props.modelValue ?? '';
    const newValue = value ?? '';
    if (oldValue !== newValue) {
      emit('update:modelValue', newValue);
      emit('change', value);
    }
  };

  /** 清空上传组件数据 */
  const clearData = () => {
    files.value = [];
  };

  /** 判断是否全部上传完成 */
  const isDone = () => {
    return !files.value.some((d) => d.status !== 'done');
  };

  /** 获取上传数据对应的值 */
  const getDataValue = (filesValue: UploadItem[]) => {
    const result: DataValueItem[] = [];
    filesValue.forEach((item) => {
      if (item.status === 'done' && item.url != null) {
        result.push({ url: item.url, name: item.name });
      }
    });
    return result;
  };

  /** 获取值对应的上传数据 */
  const getFilesValue = (
    dataValue: string | undefined | null,
    filesValue: UploadItem[]
  ) => {
    if (!dataValue) {
      return filesValue.filter((item) => item.status !== 'done');
    }
    const result: UploadItem[] = [];
    if (props.limit === 1) {
      try {
        const temp = JSON.parse(dataValue);
        if (temp) {
          const url = temp.url ?? '';
          result.push({
            key: `0-${url}`,
            url,
            name: temp.name ?? '',
            status: 'done',
            thumbnail: isImage(url)
          });
          return result;
        }
      } catch (e) {
        console.error(e);
      }
      const temp = filesValue.find((item) => item.status !== 'done');
      if (temp != null) {
        result.push(temp);
      }
      return result;
    }
    try {
      const temps: DataValueItem[] = JSON.parse(dataValue);
      filesValue.forEach((item) => {
        if (
          (item.url && temps.some((temp) => temp.url === item.url)) ||
          item.status !== 'done'
        ) {
          result.push(item);
        }
      });
      temps.forEach((temp, index) => {
        const url = temp?.url ?? '';
        if (url && !result.some((item) => item.url === url)) {
          const key = `${index}-${url}`;
          const oldIndex = result.findIndex((item) => item.key === key);
          if (oldIndex !== -1) {
            result.splice(oldIndex, 1);
          }
          result.push({
            key,
            url,
            name: temp.name ?? '',
            status: 'done',
            thumbnail: isImage(url)
          });
        }
      });
      if (props.limit != null && result.length > props.limit) {
        const temp = result.filter((item) => item.status !== 'done');
        for (const t of temp) {
          const i = result.indexOf(t);
          result.splice(i, 1);
          if (result.length <= props.limit) {
            break;
          }
        }
      }
    } catch (e) {
      console.error(e);
      filesValue.forEach((item) => {
        if (item.status !== 'done') {
          result.push(item);
        }
      });
    }
    return result;
  };

  /** 判断上传数据是否改变 */
  const filesIsChanged = (newFiles: UploadItem[], oldFiles: UploadItem[]) => {
    if (newFiles.length !== oldFiles.length) {
      return true;
    }
    for (let i = 0; i < newFiles.length; i++) {
      const newItem = newFiles[i];
      const oldItem = oldFiles[i];
      if (
        newItem.key !== oldItem.key ||
        newItem.name !== oldItem.name ||
        newItem.url !== oldItem.url ||
        newItem.status !== oldItem.status
      ) {
        return true;
      }
    }
    return false;
  };

  /** 同步绑定值 */
  watch(
    files,
    (filesValue) => {
      const dataValue = getDataValue(filesValue);
      if (props.limit === 1) {
        updateModelValue(dataValue.length ? JSON.stringify(dataValue[0]) : '');
        return;
      }
      updateModelValue(dataValue.length ? JSON.stringify(dataValue) : '');
    },
    { deep: true }
  );

  watch(
    () => props.modelValue,
    (dataValue) => {
      const filesValue = getFilesValue(dataValue, files.value);
      if (filesIsChanged(filesValue, files.value)) {
        files.value = filesValue;
      }
    },
    { immediate: true }
  );

  defineExpose({ clearData, isDone });
</script>
